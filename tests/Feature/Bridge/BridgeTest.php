<?php

namespace Tests\Feature\Bridge;

use App\Bridge\BridgeOutbox;
use App\Bridge\BridgeSignature;
use App\Bridge\OutboxDispatcher;
use App\Models\Category;
use App\Models\ContactDraft;
use App\Models\ContactSubmission;
use App\Models\QuizDraft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BridgeTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-bridge-secret';

    private const WEBHOOK = 'https://engine.test/api/v1/legacy/webhooks/ingest';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'bridge.enabled' => true,
            'bridge.secret' => self::SECRET,
            'bridge.webhook_url' => self::WEBHOOK,
            'bridge.flush_on_terminate' => false,
        ]);
    }

    private function contact(array $overrides = []): ContactSubmission
    {
        return ContactSubmission::create(array_merge([
            'name' => 'Ada Obi',
            'email' => 'ada@example.test',
            'message' => 'Hello',
            'status' => 'submitted',
            'project_details' => ['industry' => 'Agritech'],
        ], $overrides));
    }

    private function signedGet(string $uri, ?int $timestamp = null, string $secret = self::SECRET)
    {
        // Plain GET (getJson() would send "[]" as the body and break the signature).
        return $this->withHeaders(BridgeSignature::headers($secret, 'GET', $uri, '', $timestamp) + ['Accept' => 'application/json'])
            ->get($uri);
    }

    public function test_saving_a_mirrored_model_queues_one_coalesced_change(): void
    {
        $contact = $this->contact();
        $contact->update(['message' => 'Edited']);
        $contact->update(['message' => 'Edited again']);

        $this->assertSame(1, BridgeOutbox::count());
        $this->assertDatabaseHas('bridge_outbox', [
            'resource' => 'contact_submissions',
            'record_id' => $contact->id,
            'action' => 'upsert',
        ]);
    }

    public function test_unfinished_forms_are_mirrored_step_by_step(): void
    {
        $quiz = QuizDraft::create([
            'draft_key' => (string) Str::uuid(),
            'status' => 'in_progress',
            'reached_step' => 1,
            'answers' => ['profile' => ['email' => 'ama@example.test'], 'questions' => []],
            'email' => 'ama@example.test',
            'last_activity_at' => now(),
        ]);
        $quiz->forceFill(['reached_step' => 2])->save();
        $contact = ContactDraft::create([
            'draft_key' => (string) Str::uuid(),
            'status' => 'in_progress',
            'reached_step' => 1,
            'answers' => ['name' => 'Tunde'],
            'name' => 'Tunde',
            'last_activity_at' => now(),
        ]);

        $this->assertDatabaseHas('bridge_outbox', ['resource' => 'quiz_drafts', 'record_id' => $quiz->id, 'action' => 'upsert']);
        $this->assertDatabaseHas('bridge_outbox', ['resource' => 'contact_drafts', 'record_id' => $contact->id, 'action' => 'upsert']);
        $this->assertSame(2, BridgeOutbox::count());

        $this->signedGet('/api/bridge/v1/records/quiz_drafts')->assertOk()->assertJsonPath('data.0.reached_step', 2);
    }

    public function test_nothing_is_queued_when_bridge_is_disabled(): void
    {
        config(['bridge.enabled' => false]);

        $this->contact();

        $this->assertSame(0, BridgeOutbox::count());
    }

    public function test_delete_writes_a_tombstone_and_turns_pending_change_into_delete(): void
    {
        $contact = $this->contact();
        $contact->delete();

        $this->assertSame(1, BridgeOutbox::count());
        $this->assertSame('delete', BridgeOutbox::first()->action);
        $this->assertDatabaseHas('bridge_deletions', ['resource' => 'contact_submissions', 'record_id' => $contact->id]);
    }

    public function test_dispatcher_posts_signed_current_state_and_marks_delivered(): void
    {
        Http::fake([self::WEBHOOK => Http::response(['ok' => true])]);
        $contact = $this->contact();
        $contact->update(['message' => 'Latest']);

        $stats = app(OutboxDispatcher::class)->flush();

        $this->assertSame(1, $stats['delivered']);
        $this->assertNotNull(BridgeOutbox::first()->delivered_at);

        Http::assertSent(function (ClientRequest $request) use ($contact) {
            $body = $request->body();
            $change = json_decode($body, true)['changes'][0];

            $validSignature = BridgeSignature::verify(
                self::SECRET,
                $request->header(BridgeSignature::TIMESTAMP_HEADER)[0] ?? null,
                $request->header(BridgeSignature::SIGNATURE_HEADER)[0] ?? null,
                'POST',
                '/api/v1/legacy/webhooks/ingest',
                $body,
                300,
            );

            return $validSignature
                && $change['resource'] === 'contact_submissions'
                && $change['id'] === $contact->id
                && $change['action'] === 'upsert'
                && $change['data']['message'] === 'Latest'
                // raw row: JSON columns are sent exactly as stored
                && is_string($change['data']['project_details']);
        });
    }

    public function test_failed_delivery_backs_off_and_is_retried(): void
    {
        Http::fake([self::WEBHOOK => Http::response('down', 503)]);
        $this->contact();

        $stats = app(OutboxDispatcher::class)->flush();

        $row = BridgeOutbox::first();
        $this->assertSame(1, $stats['failed']);
        $this->assertSame(1, $row->attempts);
        $this->assertNull($row->delivered_at);
        $this->assertTrue($row->available_at->isFuture());
        $this->assertStringContainsString('HTTP 503', $row->last_error);

        // Not yet due → not re-sent.
        $this->assertSame(0, app(OutboxDispatcher::class)->flush()['batches']);
    }

    public function test_translation_changes_resend_the_parent_with_embedded_translations(): void
    {
        Http::fake([self::WEBHOOK => Http::response(['ok' => true])]);
        $category = Category::create(['name' => 'Guides', 'description' => 'How-tos']);
        app(OutboxDispatcher::class)->flush();

        $category->syncTranslations(['fr' => ['name' => 'Guides FR']], ['name', 'description']);
        app(OutboxDispatcher::class)->flush();

        Http::assertSent(function (ClientRequest $request) {
            $change = json_decode($request->body(), true)['changes'][0];

            return $change['resource'] === 'categories'
                && ($change['data']['_translations']['fr']['name'] ?? null) === 'Guides FR';
        });

        // Removing the translation (empty value) also re-sends the parent.
        $category->syncTranslations(['fr' => ['name' => '']], ['name', 'description']);
        $this->assertSame(1, BridgeOutbox::query()->whereNull('delivered_at')->where('resource', 'categories')->count());
    }

    public function test_bridge_api_rejects_unsigned_bad_and_stale_requests(): void
    {
        $this->getJson('/api/bridge/v1/ping')->assertStatus(401);
        $this->signedGet('/api/bridge/v1/ping', secret: 'wrong')->assertStatus(401);
        $this->signedGet('/api/bridge/v1/ping', timestamp: time() - 3600)->assertStatus(401);
        $this->signedGet('/api/bridge/v1/ping')->assertOk()->assertJsonPath('ok', true);
    }

    public function test_bridge_api_is_unavailable_when_disabled(): void
    {
        config(['bridge.enabled' => false]);

        $this->signedGet('/api/bridge/v1/ping')->assertStatus(503);
    }

    public function test_records_endpoint_pages_by_id(): void
    {
        $a = $this->contact(['email' => 'a@example.test']);
        $b = $this->contact(['email' => 'b@example.test']);
        $c = $this->contact(['email' => 'c@example.test']);

        $first = $this->signedGet('/api/bridge/v1/records/contact_submissions?limit=2')
            ->assertOk()
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('next_after_id', $b->id)
            ->json();

        $this->assertSame([$a->id, $b->id], array_column($first['data'], 'id'));

        $this->signedGet("/api/bridge/v1/records/contact_submissions?limit=2&after_id={$b->id}")
            ->assertOk()
            ->assertJsonPath('has_more', false)
            ->assertJsonPath('data.0.id', $c->id);
    }

    public function test_changes_endpoint_returns_updates_and_deletions_since_watermark(): void
    {
        $old = $this->contact(['email' => 'old@example.test']);
        DB::table('contact_submissions')->where('id', $old->id)->update(['updated_at' => '2020-01-01 00:00:00']);
        $fresh = $this->contact(['email' => 'fresh@example.test']);
        $gone = $this->contact(['email' => 'gone@example.test']);
        $gone->delete();

        $since = now()->subMinute()->format('Y-m-d H:i:s');

        $response = $this->signedGet('/api/bridge/v1/changes/contact_submissions?since='.urlencode($since))
            ->assertOk()
            ->json();

        $this->assertSame([$fresh->id], array_column($response['data'], 'id'));
        $this->assertSame([$gone->id], $response['deleted']);
        $this->assertNotEmpty($response['server_time']);
    }

    public function test_changes_cursor_pagination_handles_identical_timestamps(): void
    {
        $ids = collect(range(1, 3))->map(fn ($i) => $this->contact(['email' => "p{$i}@example.test"])->id);
        DB::table('contact_submissions')->update(['updated_at' => '2026-12-01 10:00:00']);

        $seen = [];
        $cursor = null;
        do {
            $uri = '/api/bridge/v1/changes/contact_submissions?limit=1&since='.urlencode('2026-12-01 00:00:00')
                .($cursor ? '&cursor='.$cursor : '');
            $page = $this->signedGet($uri)->assertOk()->json();
            $seen = array_merge($seen, array_column($page['data'], 'id'));
            $cursor = $page['next_cursor'];
        } while ($cursor);

        $this->assertSame($ids->all(), $seen);
    }

    public function test_ids_endpoint_and_unknown_resource(): void
    {
        $a = $this->contact();

        $this->signedGet('/api/bridge/v1/ids/contact_submissions')->assertOk()->assertJsonPath('data', [$a->id]);
        $this->signedGet('/api/bridge/v1/ids/page_visits')->assertStatus(422);
        $this->signedGet('/api/bridge/v1/records/users')->assertNotFound();
    }

    public function test_flush_command_reports_delivery(): void
    {
        Http::fake([self::WEBHOOK => Http::response(['ok' => true])]);
        $this->contact();

        $this->artisan('bridge:flush')->assertSuccessful();
        $this->artisan('bridge:status')->assertSuccessful();
    }
}
