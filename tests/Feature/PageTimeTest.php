<?php

namespace Tests\Feature;

use App\Models\PageVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PageTimeTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private function visit(array $attributes = []): PageVisit
    {
        return PageVisit::create($attributes + [
            'route_name' => 'Contact_Page', 'page_title' => 'Contact Us', 'page_url' => 'https://p23africa.com/contact',
            'device_type' => 'desktop', 'ip_address' => '1.2.3.4', 'user_agent' => self::CHROME, 'session_id' => 'test-session',
        ]);
    }

    private function report(PageVisit $visit, array $data): \Illuminate\Testing\TestResponse
    {
        return $this->withHeader('User-Agent', self::CHROME)
            ->post('/pv', $data + ['visit_id' => $visit->id, 'sig' => PageVisit::timeSignature($visit->id)]);
    }

    public function test_pages_report_to_the_session_free_endpoint(): void
    {
        $html = $this->withHeader('User-Agent', self::CHROME)->get('/contact')->assertOk()->getContent();

        $this->assertStringContainsString('js/page-time.js?v=2', $html);
        $this->assertStringContainsString('data-endpoint="' . url('/pv') . '"', $html);
        $this->assertStringNotContainsString('data-token=', $html);
    }

    public function test_the_endpoint_does_not_depend_on_the_session_token(): void
    {
        $excluded = Route::getRoutes()->getByName('track.page-time')->excludedMiddleware();

        $this->assertContains(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, $excluded);
        $this->assertContains(\App\Http\Middleware\VerifyCsrfToken::class, $excluded);
    }

    public function test_reports_need_the_signature_only_grow_and_accept_under_a_second(): void
    {
        $visit = $this->visit();

        $this->report($visit, ['time_on_page' => 30, 'sig' => 'forged'])->assertOk();
        $this->report($visit, ['sig' => PageVisit::timeSignature($visit->id)])->assertOk();
        $this->assertNull($visit->fresh()->time_on_page, 'a forged signature or a missing value records nothing');

        $this->report($visit, ['time_on_page' => 0])->assertOk();
        $this->assertSame(0, (int) $visit->fresh()->time_on_page, 'under a second is still recorded');

        $this->report($visit, ['time_on_page' => 3])->assertOk();
        $this->report($visit, ['time_on_page' => 33])->assertOk();
        $this->report($visit, ['time_on_page' => 5])->assertOk();
        $this->assertSame(33, (int) $visit->fresh()->time_on_page);
    }

    public function test_labels_explain_every_visit_without_a_time(): void
    {
        Carbon::setTestNow('2026-12-20 12:00:00');

        $this->assertSame('45 seconds (time the tab was visible)', $this->visit(['time_on_page' => 45])->timeOnPageLabel());
        $this->assertSame('Under 1 second', $this->visit(['time_on_page' => 0])->timeOnPageLabel());
        $this->assertSame('Not applicable (PDF download)', $this->visit(['route_name' => 'African_Expansion_Guide_Download'])->timeOnPageLabel());
        $this->assertSame('Not applicable (form submission)', $this->visit(['route_name' => 'BRN_Form_Submission'])->timeOnPageLabel());
        $this->assertSame('No time: no browser activity (likely automated)', $this->visit()->timeOnPageLabel());

        $old = $this->visit();
        $old->forceFill(['created_at' => '2026-12-14 21:32:13'])->save();
        $this->assertSame('Not recorded (before time tracking started on 15 Dec 2026)', $old->fresh()->timeOnPageLabel());

        Carbon::setTestNow();
    }

    public function test_admin_popup_label_and_confirmed_visitors_filter(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $timed = $this->visit(['time_on_page' => 12, 'ip_address' => '10.0.0.1']);
        $silent = $this->visit(['ip_address' => '10.0.0.2']);

        $this->actingAs($admin)->getJson("/admin/clicks/visits/{$silent->id}")
            ->assertOk()
            ->assertJsonPath('time_on_page_label', 'No time: no browser activity (likely automated)');

        $all = $this->actingAs($admin)->get('/admin/clicks/report')->assertOk()->getContent();
        $this->assertStringContainsString('10.0.0.2', $all);

        $confirmed = $this->actingAs($admin)->get('/admin/clicks/report?activity=confirmed')->assertOk()->getContent();
        $this->assertStringContainsString('10.0.0.1', $confirmed);
        $this->assertStringNotContainsString('10.0.0.2', $confirmed);
        $this->assertStringContainsString('Confirmed by a browser only', $confirmed);

        $csv = $this->actingAs($admin)->get('/admin/clicks/export?activity=confirmed')->assertOk()->streamedContent();
        $this->assertStringContainsString('Time on Page Note', $csv);
        $this->assertStringContainsString('12 seconds (time the tab was visible)', $csv);
        $this->assertStringNotContainsString('10.0.0.2', $csv);
    }
}
