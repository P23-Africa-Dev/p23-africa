<?php

namespace Tests\Feature\Bridge;

use App\Bridge\BridgeOutbox;
use App\Bridge\BridgeSignature;
use App\Mail\BrnApproved;
use App\Mail\BrnDeclined;
use App\Models\BrnSubmission;
use App\Models\ContactSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BridgeActionsTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-bridge-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'bridge.enabled' => true,
            'bridge.secret' => self::SECRET,
            'bridge.webhook_url' => 'https://engine.test/api/v1/legacy/webhooks/ingest',
            'bridge.flush_on_terminate' => false,
        ]);

        Mail::fake();
    }

    private function signed(string $method, string $uri, array $payload = [], array $actor = ['email' => 'ops@p23africa.com', 'name' => 'Ops']): TestResponse
    {
        $body = $payload === [] ? '' : json_encode($payload);

        $server = $this->transformHeadersToServerVars(
            BridgeSignature::headers(self::SECRET, $method, $uri, $body) + [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'X-Acting-User' => json_encode($actor),
            ]
        );

        return $this->call($method, $uri, [], [], [], $server, $body);
    }

    private function brn(array $overrides = []): BrnSubmission
    {
        return BrnSubmission::create(array_merge([
            'full_name' => 'Founder One',
            'email' => 'founder@example.test',
            'phone' => '+2348012345678',
            'company_name' => 'Noel Co',
            'country' => 'Nigeria',
            'position' => 'CEO',
            'number_of_employees' => '11-50',
            'selected_outcome' => 'Growth',
            'status' => 'pending',
        ], $overrides));
    }

    public function test_actions_require_a_valid_signature(): void
    {
        $brn = $this->brn();

        $this->postJson("/api/bridge/v1/brn/{$brn->id}/approve", ['tier' => 'gold'])->assertStatus(401);
        $this->assertSame('pending', $brn->fresh()->status);
    }

    public function test_approve_sets_tier_sends_email_returns_record_and_logs_actor(): void
    {
        $brn = $this->brn();
        $staff = User::factory()->create(['email' => 'ops@p23africa.com']);

        $this->signed('POST', "/api/bridge/v1/brn/{$brn->id}/approve", ['tier' => 'gold'])
            ->assertOk()
            ->assertJsonPath('data.id', $brn->id)
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.tier', 'gold')
            ->assertJsonPath('email_sent', true);

        Mail::assertSent(BrnApproved::class, fn ($mail) => $mail->hasTo('founder@example.test'));

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'marketing-engine',
            'causer_id' => $staff->id,
            'subject_id' => $brn->id,
        ]);

        // The change is also queued for the mirror like any other save.
        $this->assertDatabaseHas('bridge_outbox', ['resource' => 'brn_submissions', 'record_id' => $brn->id]);
    }

    public function test_approve_validates_tier(): void
    {
        $brn = $this->brn();

        $this->signed('POST', "/api/bridge/v1/brn/{$brn->id}/approve", ['tier' => 'diamond'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tier');

        Mail::assertNothingSent();
    }

    public function test_decline_sends_email(): void
    {
        $brn = $this->brn();

        $this->signed('POST', "/api/bridge/v1/brn/{$brn->id}/decline")
            ->assertOk()
            ->assertJsonPath('data.status', 'declined');

        Mail::assertSent(BrnDeclined::class);
    }

    public function test_mail_failure_still_reports_the_saved_status(): void
    {
        $brn = $this->brn();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->signed('POST', "/api/bridge/v1/brn/{$brn->id}/approve", ['tier' => 'silver'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('email_sent', false);
    }

    public function test_brn_delete_and_missing_record(): void
    {
        $brn = $this->brn();

        $this->signed('DELETE', "/api/bridge/v1/brn/{$brn->id}")->assertOk()->assertJsonPath('deleted', [$brn->id]);
        $this->assertNull($brn->fresh());

        $this->signed('POST', "/api/bridge/v1/brn/{$brn->id}/decline")->assertNotFound();
    }

    public function test_contact_delete_and_bulk_delete_fire_observers(): void
    {
        $a = ContactSubmission::create(['email' => 'a@example.test', 'status' => 'submitted']);
        $b = ContactSubmission::create(['email' => 'b@example.test', 'status' => 'submitted']);
        $c = ContactSubmission::create(['email' => 'c@example.test', 'status' => 'submitted']);

        $this->signed('DELETE', "/api/bridge/v1/contacts/{$a->id}")->assertOk()->assertJsonPath('deleted', [$a->id]);

        $this->signed('POST', '/api/bridge/v1/contacts/bulk-delete', ['ids' => [$b->id, $c->id, 999999]])
            ->assertOk()
            ->assertJsonPath('deleted', [$b->id, $c->id]);

        $this->assertSame(0, ContactSubmission::count());
        $this->assertSame(3, BridgeOutbox::query()->where('resource', 'contact_submissions')->where('action', 'delete')->count());
    }
}
