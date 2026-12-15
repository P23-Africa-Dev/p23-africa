<?php

namespace Tests\Feature;

use App\Models\Click;
use App\Models\PageVisit;
use App\Models\User;
use App\Support\BotDetector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BotTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
    private const SAFARI_IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';

    public function test_bots_scripts_monitors_and_head_requests_are_not_recorded(): void
    {
        $bots = [
            'curl/8.18.0',
            'Python-urllib/3.14',
            'python-requests/2.32',
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/120.0 Safari/537.36',
            'Mozilla/5.0+(compatible; UptimeRobot/2.0; http://www.uptimerobot.com/)',
            'Go-http-client/1.1',
            'Symfony',
        ];

        foreach ($bots as $userAgent) {
            $this->withHeader('User-Agent', $userAgent)->get('/contact')->assertOk();
        }
        $this->withHeader('User-Agent', '')->get('/contact')->assertOk();
        $this->withHeader('User-Agent', self::CHROME)->call('HEAD', '/contact');

        $this->assertSame(0, PageVisit::count());
        $this->assertSame(0, Click::count());
    }

    public function test_real_browsers_are_recorded_once_with_time_tracking_script(): void
    {
        $response = $this->withHeader('User-Agent', self::CHROME)->get('/contact')->assertOk();

        $visit = PageVisit::sole();
        $this->assertSame('Contact_Page', $visit->route_name);
        $this->assertFalse($visit->is_bot);
        $html = $response->getContent();
        $this->assertStringContainsString('js/page-time.js', $html);
        $this->assertStringContainsString('data-visit="' . $visit->id . '"', $html);
        $this->assertStringContainsString('data-sig="' . PageVisit::timeSignature($visit->id) . '"', $html);

        $this->withHeader('User-Agent', self::SAFARI_IPHONE)->get('/contact')->assertOk();
        $this->assertSame(2, PageVisit::count());
    }

    public function test_bot_requests_get_no_time_tracking_script(): void
    {
        $html = $this->withHeader('User-Agent', 'curl/8.0')->get('/contact')->getContent();
        $this->assertStringNotContainsString('page-time.js', $html);
    }

    public function test_time_on_page_needs_a_valid_signature_only_grows_and_is_capped(): void
    {
        $visit = $this->visit(['route_name' => 'Contact_Page', 'page_title' => 'Contact Us', 'page_url' => 'https://p23africa.com/x', 'device_type' => 'desktop', 'ip_address' => '1.2.3.4']);
        $send = fn (array $data) => $this->withHeader('User-Agent', self::CHROME)
            ->post('/track-advanced', $data + ['action' => 'time_update', 'visit_id' => $visit->id])->assertOk();

        $send(['time_on_page' => 120, 'sig' => 'forged']);
        $send(['time_on_page' => 120]);
        $this->assertNull($visit->fresh()->time_on_page);

        $sig = PageVisit::timeSignature($visit->id);
        $send(['time_on_page' => 42, 'sig' => $sig]);
        $this->assertSame(42, (int) $visit->fresh()->time_on_page);

        $send(['time_on_page' => 10, 'sig' => $sig]);
        $this->assertSame(42, (int) $visit->fresh()->time_on_page, 'a later, smaller value must not lower it');

        $send(['time_on_page' => 999999, 'sig' => $sig]);
        $this->assertSame(1800, (int) $visit->fresh()->time_on_page);

        // A signature for one visit cannot update another.
        $other = $this->visit(['route_name' => 'About_Page', 'page_title' => 'About Us', 'page_url' => 'https://p23africa.com/x', 'device_type' => 'desktop', 'ip_address' => '1.2.3.4']);
        $this->withHeader('User-Agent', self::CHROME)->post('/track-advanced', [
            'action' => 'time_update', 'visit_id' => $other->id, 'time_on_page' => 30, 'sig' => $sig,
        ])->assertOk();
        $this->assertNull($other->fresh()->time_on_page);
    }

    public function test_flag_bots_command_marks_historic_bot_rows_and_reports_exclude_them(): void
    {
        $human = $this->visit(['route_name' => 'Contact_Page', 'page_title' => 'Contact Us', 'page_url' => 'https://p23africa.com/x', 'device_type' => 'desktop', 'ip_address' => '1.1.1.1', 'user_agent' => self::CHROME]);
        $curl = $this->visit(['route_name' => 'Contact_Page', 'page_title' => 'Contact Us', 'page_url' => 'https://p23africa.com/x', 'device_type' => 'desktop', 'ip_address' => '2.2.2.2', 'user_agent' => 'curl/8.18.0']);
        $google = $this->visit(['route_name' => 'Contact_Page', 'page_title' => 'Contact Us', 'page_url' => 'https://p23africa.com/x', 'device_type' => 'desktop', 'ip_address' => '3.3.3.3', 'user_agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']);
        $empty = $this->visit(['route_name' => 'Contact_Page', 'page_title' => 'Contact Us', 'page_url' => 'https://p23africa.com/x', 'device_type' => 'desktop', 'ip_address' => '4.4.4.4', 'user_agent' => '']);

        $this->artisan('analytics:flag-bots', ['--dry-run' => true])->expectsOutput('Would flag 3 of 4 visits as bots.')->assertSuccessful();
        $this->assertSame(0, PageVisit::where('is_bot', true)->count());

        $this->artisan('analytics:flag-bots')->expectsOutput('Flagged 3 of 4 visits as bots.')->assertSuccessful();
        $this->assertFalse($human->fresh()->is_bot);
        $this->assertTrue($curl->fresh()->is_bot);
        $this->assertTrue($google->fresh()->is_bot);
        $this->assertTrue($empty->fresh()->is_bot);
        $this->assertSame([$human->id], PageVisit::humans()->pluck('id')->all());

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/clicks/report')
            ->assertOk()
            ->assertSee('1.1.1.1')
            ->assertDontSee('2.2.2.2')
            ->assertDontSee('3.3.3.3');
    }

    public function test_visit_details_endpoint_returns_real_values_for_admins_only(): void
    {
        $visit = $this->visit([
            'route_name' => 'Contact_Page', 'page_title' => 'Contact Us', 'page_url' => 'https://p23africa.com/contact',
            'device_type' => 'desktop', 'ip_address' => '102.88.166.107', 'user_agent' => self::CHROME,
            'browser' => 'Chrome', 'browser_version' => '131', 'session_id' => 'abc123',
            'country' => 'Nigeria', 'city' => 'Lagos', 'timezone' => 'Africa/Lagos',
            'screen_width' => 1366, 'screen_height' => 768, 'time_on_page' => 37,
        ]);

        $this->getJson('/admin/clicks/visits/' . $visit->id)->assertUnauthorized();

        $first = $this->actingAs($this->admin())->getJson('/admin/clicks/visits/' . $visit->id)
            ->assertOk()
            ->assertJson([
                'id' => $visit->id,
                'session_id' => 'abc123',
                'screen' => '1366x768',
                'timezone' => 'Africa/Lagos',
                'time_on_page' => 37,
                'location' => 'Lagos, Nigeria',
                'is_bot' => false,
            ])->json();
        $second = $this->getJson('/admin/clicks/visits/' . $visit->id)->json();
        $this->assertSame($first, $second, 'the same visit must always show the same details');

        $this->getJson('/admin/clicks/visits/999999')->assertNotFound();

        // The report page no longer fabricates values in the popup.
        $html = $this->get('/admin/clicks/report')->assertOk()->getContent();
        $this->assertStringNotContainsString('Math.random() * 300', $html);
        $this->assertStringNotContainsString('1920x1080', $html);
    }

    public function test_detector_accepts_common_real_browsers(): void
    {
        foreach ([
            self::CHROME,
            self::SAFARI_IPHONE,
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Safari/605.1.15',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:132.0) Gecko/20100101 Firefox/132.0',
            'Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0',
        ] as $userAgent) {
            $this->assertFalse(BotDetector::isBotUserAgent($userAgent), $userAgent);
        }
    }

    private function visit(array $attributes): PageVisit
    {
        return PageVisit::create($attributes + [
            'page_url' => 'https://p23africa.com/contact',
            'user_agent' => self::CHROME,
            'session_id' => 'test-session',
            'device_type' => 'desktop',
        ]);
    }

    private function admin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
