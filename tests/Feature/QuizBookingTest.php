<?php

namespace Tests\Feature;

use App\Bridge\RecordSerializer;
use App\Mail\ChallengeResult;
use App\Mail\ContactFormMail;
use App\Mail\ThankYouMail;
use App\Models\ContactSubmission;
use App\Models\Lead;
use App\Models\QuizSubmission;
use App\Support\QuizAssessment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Spatie\Permission\Models\Role;
use App\Services\GoogleCalendarService;
use Tests\TestCase;

class QuizBookingTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    /** @var list<array> */
    private array $calendarCalls = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        foreach (['admin', 'supervisor'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        config([
            'quiz_assessment.notify_email' => 'quiz-team@example.test',
            'contact.notify_email' => 'office@example.test',
            'contact.calendar_guest_email' => 'office@example.test',
        ]);
        $this->withHeader('User-Agent', self::BROWSER);

        $this->mock(GoogleCalendarService::class, function (MockInterface $mock) {
            $mock->shouldReceive('createEvent')->andReturnUsing(function (...$args) {
                $this->calendarCalls[] = $args;

                return ['success' => true, 'event_id' => 'evt_1', 'meet_link' => 'https://meet.google.com/abc', 'html_link' => 'https://calendar.test/evt_1'];
            });
        });
    }

    private function finishQuiz(string $prefix = '', array $extra = []): QuizSubmission
    {
        $answers = [];
        foreach (QuizAssessment::questionIds() as $id) {
            $answers[$id] = 2;
        }

        $this->postJson($prefix.'/submit-challenge', array_replace([
            'draft_key' => (string) Str::uuid(),
            'full_name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
            'phone' => '+44 7700 900077',
            'company_name' => 'Quiz Co',
            'website' => 'www.quizco.test',
            'role' => 'CEO',
            'industry' => 'FinTech',
            'target_markets' => ['Kenya', 'Ghana'],
            'expansion_plans' => 'Open a Nairobi office next year.',
            'cat5_na' => false,
            'answers' => $answers,
            'company_fax' => '',
        ], $extra))->assertOk();

        return QuizSubmission::latest('id')->firstOrFail();
    }

    private function slot(): array
    {
        return [
            'session_date' => now()->addDays(3)->format('Y-m-d'),
            'session_time' => '10:30',
            'timezone' => 'GMT',
        ];
    }

    public function test_finishing_the_quiz_gives_a_private_booking_link_on_screen_and_in_the_email(): void
    {
        $response = $this->postJson('/submit-challenge', [
            'draft_key' => (string) Str::uuid(),
            'full_name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
            'company_name' => 'Quiz Co',
            'answers' => array_fill_keys(QuizAssessment::questionIds(), 1),
            'cat5_na' => false,
        ])->assertOk();

        $quiz = QuizSubmission::sole();
        $this->assertSame(48, strlen($quiz->booking_token));
        $this->assertSame(url('/quiz/book/'.$quiz->booking_token), $response->json('booking_url'));
        $this->assertArrayNotHasKey('booking_token', $quiz->toArray());

        Mail::assertSent(ChallengeResult::class, function (ChallengeResult $mail) use ($quiz) {
            $this->assertStringContainsString('/quiz/book/'.$quiz->booking_token, $mail->render());

            return true;
        });
    }

    public function test_opening_the_link_shows_the_calendar_without_saving_or_sending_anything(): void
    {
        $quiz = $this->finishQuiz();
        Mail::fake();

        $this->get('/quiz/book/'.$quiz->booking_token)
            ->assertOk()
            ->assertSee('Hi Ada, pick a convenient date and time for your call about Quiz Co')
            ->assertSee('quiz/book/'.$quiz->booking_token, false)
            ->assertSee('scheduleForm', false);

        $this->assertSame(0, ContactSubmission::count());
        Mail::assertNothingSent();
        $this->assertSame([], $this->calendarCalls);
    }

    public function test_an_unknown_link_goes_to_the_contact_form(): void
    {
        $this->get('/quiz/book/'.str_repeat('x', 48))->assertRedirect(url('/contact'));
        $this->postJson('/quiz/book/'.str_repeat('x', 48), $this->slot())->assertNotFound();
        $this->assertSame(0, ContactSubmission::count());
    }

    public function test_booking_creates_the_enquiry_lead_emails_and_calendar_event_like_the_contact_form(): void
    {
        $quiz = $this->finishQuiz();
        Mail::fake();

        $this->postJson('/quiz/book/'.$quiz->booking_token, $this->slot())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user_email', 'ada@example.test');

        $contact = ContactSubmission::sole();
        $this->assertSame('Ada Lovelace', $contact->name);
        $this->assertSame('ada@example.test', $contact->email);
        $this->assertSame('Quiz Co', $contact->company_name);
        $this->assertSame('+44', $contact->country_code);
        $this->assertSame('7700900077', $contact->phone);
        $this->assertSame(['Market Entry & Expansion'], $contact->services);
        $this->assertNull($contact->budget_range);
        $this->assertSame('submitted', $contact->status);
        $this->assertStringContainsString('Readiness Assessment', $contact->message);
        $this->assertStringContainsString('Open a Nairobi office next year.', $contact->message);

        $details = $contact->project_details;
        $this->assertSame('readiness_assessment', $details['source']);
        $this->assertSame($quiz->id, $details['quiz_submission_id']);
        $this->assertSame('CEO', $details['role']);
        $this->assertSame('FinTech', $details['industry']);
        $this->assertSame('https://www.quizco.test', $details['company_website']);
        $this->assertSame(['Kenya', 'Ghana'], $details['expansion_markets']);
        $this->assertSame('discovery', $details['assessment_outcome']);
        $this->assertSame($quiz->tier_name, $details['readiness']['tier']);
        $this->assertSame('scheduled', $details['discovery_request']['status']);
        $this->assertSame('https://meet.google.com/abc', $details['discovery_request']['meet_link']);
        $this->assertSame($this->slot()['session_date'], $details['discovery_request']['preferred_date']);

        $this->assertSame($contact->id, $quiz->refresh()->contact_submission_id);
        $this->assertSame(1, Lead::where('source_type', 'contact_submission')->where('source_id', $contact->id)->count());

        // The office gets the new-enquiry email and the discovery-request email; the visitor gets the thank-you.
        Mail::assertSent(ContactFormMail::class, 2);
        Mail::assertSent(ContactFormMail::class, fn ($mail) => $mail->hasTo('office@example.test'));
        Mail::assertSent(ThankYouMail::class, fn ($mail) => $mail->hasTo('ada@example.test'));
        $this->assertNotNull($contact->email_sent_at);

        $this->assertCount(1, $this->calendarCalls);
        $this->assertSame(['office@example.test', 'ada@example.test'], $this->calendarCalls[0][5]);
    }

    public function test_booking_twice_never_creates_a_second_enquiry_or_event(): void
    {
        $quiz = $this->finishQuiz();

        $this->postJson('/quiz/book/'.$quiz->booking_token, $this->slot())->assertOk();
        Mail::fake();
        $this->postJson('/quiz/book/'.$quiz->booking_token, array_replace($this->slot(), ['session_time' => '15:00']))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSame(1, ContactSubmission::count());
        $this->assertCount(1, $this->calendarCalls);
        Mail::assertNothingSent();

        // Opening the link again shows that the call is booked instead of the calendar.
        $this->get('/quiz/book/'.$quiz->booking_token)
            ->assertOk()
            ->assertSee('Your call is already booked')
            ->assertDontSee('scheduleForm', false);
    }

    public function test_a_bad_time_is_rejected(): void
    {
        $quiz = $this->finishQuiz();

        $this->postJson('/quiz/book/'.$quiz->booking_token, ['session_date' => now()->subDay()->format('Y-m-d'), 'session_time' => '10:30', 'timezone' => 'GMT'])
            ->assertStatus(422)->assertJsonValidationErrors('session_date');
        $this->postJson('/quiz/book/'.$quiz->booking_token, array_replace($this->slot(), ['timezone' => 'Mars/Base']))
            ->assertStatus(422)->assertJsonValidationErrors('timezone');

        $this->assertSame(0, ContactSubmission::count());
    }

    public function test_a_french_quiz_taker_books_in_french(): void
    {
        $quiz = $this->finishQuiz('/fr');
        $this->assertSame(url('/fr/quiz/book/'.$quiz->booking_token), $quiz->bookingUrl());

        $this->get('/fr/quiz/book/'.$quiz->booking_token)->assertOk()->assertSee('Bonjour Ada');
        Mail::fake();
        $this->postJson('/fr/quiz/book/'.$quiz->booking_token, $this->slot())->assertOk();

        $this->assertSame('fr', ContactSubmission::sole()->locale);
        Mail::assertSent(ThankYouMail::class, fn (ThankYouMail $mail) => $mail->locale === 'fr');
    }

    public function test_no_phone_books_without_one(): void
    {
        $quiz = $this->finishQuiz('', ['phone' => '']);
        $this->postJson('/quiz/book/'.$quiz->booking_token, $this->slot())->assertOk();

        $contact = ContactSubmission::sole();
        $this->assertNull($contact->phone);
        $this->assertNull($contact->country_code);
    }

    public function test_the_booking_token_is_never_sent_to_the_marketing_engine(): void
    {
        $quiz = $this->finishQuiz();
        $record = RecordSerializer::fetch('quiz_submissions', [$quiz->id])[$quiz->id];

        $this->assertArrayNotHasKey('booking_token', $record);
        $this->assertArrayHasKey('contact_submission_id', $record);
    }
}
