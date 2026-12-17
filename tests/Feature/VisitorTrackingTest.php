<?php

namespace Tests\Feature;

use App\Bridge\BridgeResources;
use App\Bridge\BridgeSignature;
use App\Models\ContactSubmission;
use App\Models\PageVisit;
use App\Models\TrackedEvent;
use App\Support\VisitorIds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VisitorTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private const BOT = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    private const VID = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const SID = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    private function visit(array $attributes = []): PageVisit
    {
        return PageVisit::create($attributes + [
            'route_name' => 'Service_Page', 'page_title' => 'Our Services', 'page_url' => 'https://p23africa.com/services',
            'device_type' => 'desktop', 'ip_address' => '1.2.3.4', 'user_agent' => self::CHROME, 'session_id' => 's',
            'visitor_id' => self::VID, 'visit_session_id' => self::SID,
        ]);
    }

    private function event(PageVisit $visit, array $data, string $agent = self::CHROME): \Illuminate\Testing\TestResponse
    {
        return $this->withHeader('User-Agent', $agent)
            ->post('/te', $data + ['visit_id' => $visit->id, 'sig' => PageVisit::timeSignature($visit->id)]);
    }

    public function test_a_page_view_issues_random_ids_and_stores_them_on_the_visit(): void
    {
        $response = $this->withHeader('User-Agent', self::CHROME)->get('/contact')->assertOk();

        $vid = $response->getCookie(VisitorIds::VISITOR, false);
        $sid = $response->getCookie(VisitorIds::SESSION, false);
        $this->assertNotNull($vid);
        $this->assertNotNull($sid);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $vid->getValue(), 'plain random id, not encrypted or personal');
        $this->assertTrue($vid->isHttpOnly());
        $this->assertGreaterThan(now()->addDays(300)->timestamp, $vid->getExpiresTime(), 'the visitor id lasts a year');
        $this->assertLessThanOrEqual(now()->addMinutes(31)->timestamp, $sid->getExpiresTime(), 'the session id ends after 30 idle minutes');

        $visit = PageVisit::latest('id')->first();
        $this->assertSame($vid->getValue(), $visit->visitor_id);
        $this->assertSame($sid->getValue(), $visit->visit_session_id);
        $this->assertFalse($visit->is_bot);
    }

    public function test_returning_browsers_keep_their_ids_and_bad_values_are_replaced(): void
    {
        $this->withUnencryptedCookies([VisitorIds::VISITOR => self::VID, VisitorIds::SESSION => self::SID])
            ->withHeader('User-Agent', self::CHROME)->get('/contact')->assertOk()
            ->assertCookie(VisitorIds::SESSION, self::SID, false);

        $this->assertSame([self::VID, self::SID], [PageVisit::latest('id')->value('visitor_id'), PageVisit::latest('id')->value('visit_session_id')]);

        $this->withUnencryptedCookies([VisitorIds::VISITOR => 'not-an-id'])
            ->withHeader('User-Agent', self::CHROME)->get('/contact')->assertOk();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', PageVisit::latest('id')->value('visitor_id'));
        $this->assertNotSame('not-an-id', PageVisit::latest('id')->value('visitor_id'));
    }

    public function test_bots_get_no_visit_and_no_ids(): void
    {
        $response = $this->withHeader('User-Agent', self::BOT)->get('/contact')->assertOk();

        $this->assertNull($response->getCookie(VisitorIds::VISITOR, false));
        $this->assertSame(0, PageVisit::count());
    }

    public function test_forms_are_stamped_with_the_browser_ids_and_other_records_are_not(): void
    {
        $this->app->instance('request', Request::create('/contact', 'POST', [], [VisitorIds::VISITOR => self::VID, VisitorIds::SESSION => self::SID]));
        $lead = ContactSubmission::create(['name' => 'Ada', 'email' => 'ada@example.test', 'message' => 'Hi', 'status' => 'submitted']);
        $this->assertSame([self::VID, self::SID], [$lead->visitor_id, $lead->visit_session_id]);

        $this->app->instance('request', Request::create('/api/bridge/v1/contact', 'POST'));
        $other = ContactSubmission::create(['name' => 'Bo', 'email' => 'bo@example.test', 'message' => 'Hi', 'status' => 'submitted']);
        $this->assertNull($other->visitor_id, 'no browser cookies → nothing invented');
        $this->assertNull($other->visit_session_id);
    }

    public function test_pages_load_the_event_script_and_the_endpoint_skips_the_session_token(): void
    {
        $html = $this->withHeader('User-Agent', self::CHROME)->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('data-events="'.url('/te').'"', $html);

        $excluded = Route::getRoutes()->getByName('track.event')->excludedMiddleware();
        $this->assertContains(\App\Http\Middleware\VerifyCsrfToken::class, $excluded);
    }

    public function test_cta_clicks_are_stored_against_their_visit(): void
    {
        $visit = $this->visit();

        $this->event($visit, ['key' => 'book_consultation', 'label' => "  Book a\n <b>strategy</b> call ", 'target' => 'https://p23africa.com/book-consultation?utm_source=x&email=a@b.c'])
            ->assertOk()->assertJson(['status' => 'success']);
        $this->event($visit, ['key' => 'email_click', 'target' => 'mailto:someone@p23africa.com?subject=Hi']);
        $this->event($visit, ['key' => 'download_sales_book', 'kind' => 'form']);

        $events = TrackedEvent::orderBy('id')->get();
        $this->assertCount(3, $events);
        $this->assertSame('Book a strategy call', $events[0]->label);
        $this->assertSame('https://p23africa.com/book-consultation', $events[0]->target_url, 'no query strings');
        $this->assertSame(['Service_Page', $visit->id, self::VID, self::SID], [$events[0]->route_name, $events[0]->page_visit_id, $events[0]->visitor_id, $events[0]->visit_session_id]);
        $this->assertSame('mailto:@p23africa.com', $events[1]->target_url, 'no email address kept');
        $this->assertSame(['kind' => 'form'], $events[2]->payload);
    }

    public function test_forged_bot_bad_and_repeated_events_are_ignored(): void
    {
        $visit = $this->visit();

        $this->event($visit, ['key' => 'book_consultation', 'sig' => 'forged'])->assertJson(['status' => 'ignored']);
        $this->event($visit, ['key' => 'book_consultation'], self::BOT)->assertJson(['status' => 'ignored']);
        $this->event($visit, ['key' => 'Bad Key!'])->assertJson(['status' => 'ignored']);
        $this->assertSame(0, TrackedEvent::count());

        $this->event($visit, ['key' => 'whatsapp_click'])->assertJson(['status' => 'success']);
        $this->event($visit, ['key' => 'whatsapp_click'])->assertJson(['status' => 'ignored']);
        $this->assertSame(1, TrackedEvent::count(), 'a double click counts once');

        $this->travel(3)->seconds();
        $this->event($visit, ['key' => 'whatsapp_click'])->assertJson(['status' => 'success']);
        $this->assertSame(2, TrackedEvent::count());
    }

    public function test_events_are_pulled_by_the_marketing_engine(): void
    {
        config(['bridge.enabled' => true, 'bridge.secret' => 'test-bridge-secret', 'bridge.flush_on_terminate' => false]);
        $this->assertFalse(BridgeResources::get('tracked_events')['push'], 'high volume: pulled, not pushed');

        $visit = $this->visit();
        $this->event($visit, ['key' => 'apply_noel']);

        $uri = '/api/bridge/v1/records/tracked_events';
        $this->withHeaders(BridgeSignature::headers('test-bridge-secret', 'GET', $uri, '') + ['Accept' => 'application/json'])
            ->get($uri)->assertOk()
            ->assertJsonPath('data.0.event_key', 'apply_noel')
            ->assertJsonPath('data.0.visitor_id', self::VID)
            ->assertJsonPath('data.0.visit_session_id', self::SID);

        $uri = '/api/bridge/v1/records/page_visits';
        $this->withHeaders(BridgeSignature::headers('test-bridge-secret', 'GET', $uri, '') + ['Accept' => 'application/json'])
            ->get($uri)->assertOk()
            ->assertJsonPath('data.0.visitor_id', self::VID)
            ->assertJsonPath('data.0.is_bot', 0);
    }
}
