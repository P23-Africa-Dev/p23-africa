<?php

namespace Tests\Feature\Bridge;

use App\Bridge\BridgeSignature;
use App\Mail\ConsultationAdminReply;
use App\Mail\ConsultationScheduledMail;
use App\Mail\EventFeedbackMail;
use App\Mail\EventReminderMail;
use App\Mail\PaymentAssistanceInstructionsMail;
use App\Mail\SalesBookDownloadMail;
use App\Models\Blog;
use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\ConsultationApplication;
use App\Models\Event;
use App\Models\Payment;
use App\Models\PlaybookDownload;
use App\Models\SalesBookDownload;
use App\Models\ScheduledSession;
use App\Models\Seat;
use App\Services\GoogleCalendarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use Tests\TestCase;

class BridgeContentActionsTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-bridge-secret';

    // 1x1 transparent PNG
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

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
        Storage::fake('public');
    }

    private function signed(string $method, string $uri, array $payload = []): TestResponse
    {
        $body = $payload === [] ? '' : json_encode($payload);

        $server = $this->transformHeadersToServerVars(
            BridgeSignature::headers(self::SECRET, $method, $uri, $body) + [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'X-Acting-User' => json_encode(['email' => 'ops@p23africa.com', 'name' => 'Ops Person']),
            ]
        );

        return $this->call($method, $uri, [], [], [], $server, $body);
    }

    private function eventPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Growth Summit',
            'subtitle' => 'Lagos edition',
            'description' => '<p>Hello</p><script>alert(1)</script>',
            'link' => 'https://zoom.us/j/123',
            'event_date' => now()->addWeek()->toDateString(),
            'event_time' => '10:00',
            'venue' => 'Online',
            'visibility' => 'public',
            'display' => 'open_to_all',
            'booking_fields' => ['name', 'email', 'phone'],
            'translations' => ['fr' => ['title' => 'Sommet de croissance']],
        ], $overrides);
    }

    // ---- Events ----------------------------------------------------------------

    public function test_event_create_sanitises_uploads_image_and_translates(): void
    {
        $response = $this->signed('POST', '/api/bridge/v1/events', $this->eventPayload([
            'image' => ['name' => 'poster.png', 'content' => self::PNG],
        ]))->assertCreated();

        $event = Event::query()->sole();
        $this->assertSame('https://zoom.us/j/123', $event->link);
        $this->assertSame(['name', 'email', 'phone'], $event->booking_fields);
        $this->assertStringNotContainsString('<script>', $event->description);
        $this->assertSame('growth-summit', $event->slug);
        Storage::disk('public')->assertExists($event->image);

        $response->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data._translations.fr.title', 'Sommet de croissance');
        $this->assertNotNull($response->json('data._files.image'));
    }

    public function test_event_create_validates_like_the_dashboard(): void
    {
        $this->signed('POST', '/api/bridge/v1/events', $this->eventPayload(['event_date' => now()->subDay()->toDateString(), 'title' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['event_date', 'title']);

        $this->signed('POST', '/api/bridge/v1/events', $this->eventPayload(['image' => ['name' => 'x.txt', 'content' => base64_encode('plain text')]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('image');
    }

    public function test_event_update_records_history_and_notifies_attendees(): void
    {
        $event = Event::create($this->eventPayload() + ['slug' => 'x']);
        Seat::create(['event_id' => $event->id, 'name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'seat_code' => 'A1']);

        $this->signed('POST', "/api/bridge/v1/events/{$event->id}", $this->eventPayload([
            'venue' => 'Eko Hotel',
            'notify_attendees' => true,
            'translations' => [],
        ]))->assertOk()
            ->assertJsonPath('data.venue', 'Eko Hotel')
            ->assertJsonPath('notified', 1)
            ->assertJsonPath('changed_fields', fn ($fields) => in_array('venue', $fields, true));

        $this->assertDatabaseHas('event_update_histories', ['event_id' => $event->id, 'notified_attendees_count' => 1]);
        $this->assertSame([], $event->fresh()->translationMap());
    }

    public function test_event_reminder_feedback_and_delete(): void
    {
        $event = Event::create($this->eventPayload() + ['slug' => 'x']);
        Seat::create(['event_id' => $event->id, 'name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'seat_code' => 'A1']);

        $this->signed('POST', "/api/bridge/v1/events/{$event->id}/send-reminder", ['type' => '24hr'])
            ->assertOk()->assertJsonPath('sent', 1);
        Mail::assertSent(EventReminderMail::class);
        $this->assertNotNull($event->fresh()->reminder_24hr_sent_at);

        $this->signed('POST', "/api/bridge/v1/events/{$event->id}/send-feedback")->assertOk()->assertJsonPath('sent', 1);
        Mail::assertSent(EventFeedbackMail::class);

        $this->signed('DELETE', "/api/bridge/v1/events/{$event->id}")->assertOk()->assertJsonPath('deleted', [$event->id]);
        $this->assertNull($event->fresh());
    }

    public function test_reminder_without_attendees_is_rejected(): void
    {
        $event = Event::create($this->eventPayload() + ['slug' => 'x']);

        $this->signed('POST', "/api/bridge/v1/events/{$event->id}/send-reminder", ['type' => '15min'])->assertStatus(422);
    }

    // ---- Resource hub ----------------------------------------------------------

    public function test_blog_and_category_crud(): void
    {
        \App\Models\User::factory()->create(); // blogs need an author on the old site
        $category = $this->signed('POST', '/api/bridge/v1/categories', ['name' => 'Funding', 'translations' => ['de' => ['name' => 'Finanzierung']]])
            ->assertCreated()
            ->assertJsonPath('data._translations.de.name', 'Finanzierung')
            ->json('data.id');

        $blogId = $this->signed('POST', '/api/bridge/v1/blogs', [
            'title' => 'How to raise',
            'content_1' => '<p>Body</p>',
            'category_id' => $category,
            'image' => ['name' => 'cover.png', 'content' => self::PNG],
            'pdf' => ['name' => 'guide.pdf', 'content' => base64_encode("%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF")],
        ])->assertCreated()->json('data.id');

        $blog = Blog::query()->findOrFail($blogId);
        Storage::disk('public')->assertExists([$blog->image_path, $blog->pdf_path]);

        $this->signed('POST', "/api/bridge/v1/blogs/{$blogId}", [
            'title' => 'How to raise money',
            'content_1' => '<p>Body</p>',
            'remove_pdf' => true,
            'created_at' => '2025-01-02 09:00:00',
        ])->assertOk()->assertJsonPath('data.pdf_path', null);
        Storage::disk('public')->assertMissing($blog->pdf_path);
        $this->assertSame('2025-01-02', $blog->fresh()->created_at->toDateString());

        $this->signed('POST', "/api/bridge/v1/categories/{$category}", ['name' => 'Fundraising'])->assertOk()->assertJsonPath('data.name', 'Fundraising');
        $this->signed('DELETE', "/api/bridge/v1/blogs/{$blogId}")->assertOk();
        $this->signed('DELETE', "/api/bridge/v1/categories/{$category}")->assertOk();
        $this->assertSame(0, Blog::count() + Category::count());
    }

    // ---- Ebooks ----------------------------------------------------------------

    public function test_ebook_delete_phone_update_and_resend(): void
    {
        $playbook = PlaybookDownload::create(['name' => 'A', 'email' => 'a@example.test', 'company' => 'A Co']);
        $pending = SalesBookDownload::create(['name' => 'B', 'email' => 'b@example.test', 'company' => 'B Co', 'phone' => '1']);

        $this->signed('DELETE', "/api/bridge/v1/ebooks/playbook/{$playbook->id}")->assertOk();
        $this->assertNull($playbook->fresh());

        $this->signed('POST', "/api/bridge/v1/ebooks/sales-book/{$pending->id}/phone", ['phone' => '+234 800 000'])
            ->assertOk()->assertJsonPath('data.phone', '+234 800 000');

        $this->signed('POST', '/api/bridge/v1/ebooks/sales-book/resend-pending')
            ->assertOk()->assertJsonPath('sent_count', 1)->assertJsonCount(1, 'records');
        Mail::assertSent(SalesBookDownloadMail::class);
        $this->assertNotNull($pending->fresh()->email_sent_at);

        $this->signed('DELETE', '/api/bridge/v1/ebooks/unknown/1')->assertNotFound();
    }

    // ---- Consultations ---------------------------------------------------------

    private function consultation(array $overrides = []): ConsultationApplication
    {
        return ConsultationApplication::create(array_merge([
            'name' => 'Client One',
            'email' => 'client@example.test',
            'phone' => '+2348000000',
            'company' => 'Client Co',
            'industry' => 'Fintech',
            'business_description' => 'We build things.',
            'status' => 'pending',
        ], $overrides));
    }

    public function test_consultation_reply_payment_help_and_mark_paid(): void
    {
        $application = $this->consultation();

        $this->signed('POST', "/api/bridge/v1/consultations/{$application->id}/reply", ['message' => 'Hi there'])
            ->assertOk()
            ->assertJsonPath('email_sent', true)
            ->assertJsonPath('related.chat_messages.0.sender_type', 'admin');
        Mail::assertSent(ConsultationAdminReply::class);

        $messageId = ChatMessage::query()->value('id');
        ChatMessage::query()->whereKey($messageId)->update(['is_read' => false]);
        $this->signed('POST', "/api/bridge/v1/chat-messages/{$messageId}/read")->assertOk()->assertJsonPath('data.is_read', 1);

        $this->signed('POST', "/api/bridge/v1/consultations/{$application->id}/payment-instructions", ['instructions' => 'Pay by bank transfer to ...'])
            ->assertOk()->assertJsonPath('data.status', 'payment_assistance');
        Mail::assertSent(PaymentAssistanceInstructionsMail::class);

        $this->signed('POST', "/api/bridge/v1/consultations/{$application->id}/mark-paid", ['reference' => 'TRX-1'])
            ->assertOk()
            ->assertJsonPath('created', true)
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('related.consultation_payments.0.payment_reference', 'TRX-1');

        // A second call does not double-record the payment.
        $this->signed('POST', "/api/bridge/v1/consultations/{$application->id}/mark-paid")->assertOk()->assertJsonPath('created', false);
        $this->assertSame(1, Payment::count());
    }

    public function test_consultation_schedule_uses_google_calendar_and_emails(): void
    {
        $application = $this->consultation(['status' => 'paid']);

        $this->mock(GoogleCalendarService::class, function (MockInterface $mock) {
            $mock->shouldReceive('createEvent')->once()->andReturn([
                'success' => true, 'event_id' => 'evt_1', 'meet_link' => 'https://meet.google.com/abc', 'html_link' => 'https://calendar.google.com/x',
            ]);
            $mock->shouldReceive('generateIcsFile')->once()->andReturn("BEGIN:VCALENDAR\nEND:VCALENDAR");
        });

        $this->signed('POST', "/api/bridge/v1/consultations/{$application->id}/schedule", [
            'session_date' => now()->addDays(3)->toDateString(),
            'session_time' => '14:30',
            'timezone' => 'Africa/Lagos',
        ])->assertOk()
            ->assertJsonPath('meet_link', 'https://meet.google.com/abc')
            ->assertJsonPath('data.status', 'scheduled')
            ->assertJsonPath('related.scheduled_sessions.0.google_meet_link', 'https://meet.google.com/abc');

        Mail::assertSent(ConsultationScheduledMail::class);
    }

    public function test_consultation_schedule_failure_returns_502_without_session(): void
    {
        $application = $this->consultation(['status' => 'paid']);
        $this->mock(GoogleCalendarService::class, fn (MockInterface $mock) => $mock->shouldReceive('createEvent')->andReturn(['success' => false, 'error' => 'token expired']));

        $this->signed('POST', "/api/bridge/v1/consultations/{$application->id}/schedule", [
            'session_date' => now()->addDays(3)->toDateString(),
            'session_time' => '14:30',
            'timezone' => 'Africa/Lagos',
        ])->assertStatus(502);

        $this->assertSame(0, ScheduledSession::count());
    }

    public function test_consultation_delete_removes_children_and_bulk_delete(): void
    {
        $a = $this->consultation();
        $b = $this->consultation(['email' => 'b@example.test']);
        ChatMessage::create(['consultation_application_id' => $a->id, 'sender_name' => 'A', 'sender_email' => 'a@x.test', 'message' => 'hi', 'sender_type' => 'user', 'is_read' => false, 'sent_at' => now()]);

        $this->signed('DELETE', "/api/bridge/v1/consultations/{$a->id}")->assertOk()->assertJsonPath('deleted', [$a->id]);
        $this->assertSame(0, ChatMessage::count());

        $this->signed('POST', '/api/bridge/v1/consultations/bulk-delete', ['ids' => [$b->id, 99999]])->assertOk()->assertJsonPath('deleted', [$b->id]);
        $this->assertSame(0, ConsultationApplication::count());
    }
}
