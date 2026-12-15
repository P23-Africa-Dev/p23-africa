<?php

namespace Tests\Feature;

use App\Mail\ContactDailyDigestMail;
use App\Models\ContactDraft;
use App\Models\ContactSubmission;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContactDailyDigestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Fake clock in UTC, like production. */
    private function nowLondon(string $time): void
    {
        Carbon::setTestNow(Carbon::parse($time, 'Europe/London')->utc());
    }

    /** A draft whose last activity is at a London wall-clock time. */
    private function draftAt(string $londonTime, string $name, int $reached = 2, array $extra = []): ContactDraft
    {
        $at = Carbon::parse($londonTime, 'Europe/London')->utc();
        $answers = ['step_1' => ['name' => $name, 'email' => Str::slug($name) . '@example.test', 'phone' => '8031234567', 'country_code' => '+234', 'company_name' => $name . ' Ltd', 'industry' => 'Technology']];
        if ($reached >= 3 || !empty($extra['send_attempted_at'])) {
            $answers['step_2'] = ['selected_services' => ['Market Entry & Expansion'], 'message' => 'Goals of ' . $name, 'referral_source' => 'Google'];
        }
        if (!empty($extra['send_attempted_at'])) {
            $answers['step_3'] = ['start_timeline' => 'As soon as possible', 'budget_range' => '2500'];
        }

        $draft = ContactDraft::create(array_merge([
            'draft_key' => (string) Str::uuid(),
            'reached_step' => $reached,
            'answers' => $answers,
            'name' => $name,
            'email' => Str::slug($name) . '@example.test',
            'phone' => '8031234567',
            'country_code' => '+234',
            'company_name' => $name . ' Ltd',
            'last_activity_at' => $at,
        ], $extra));
        $draft->forceFill(['created_at' => $at->copy()->subMinutes(5)])->saveQuietly();

        return $draft;
    }

    private function sentDigest(): ContactDailyDigestMail
    {
        $sent = null;
        Mail::assertSent(ContactDailyDigestMail::class, function (ContactDailyDigestMail $mail) use (&$sent) {
            $sent = $mail;

            return true;
        });

        return $sent;
    }

    public function test_it_is_scheduled_daily_at_9am_london_time_with_a_daily_prune(): void
    {
        $events = collect(app(Schedule::class)->events());
        $digest = $events->first(fn ($e) => str_contains((string) $e->command, 'contact:daily-digest'));
        $prune = $events->first(fn ($e) => str_contains((string) $e->command, 'model:prune') && str_contains((string) $e->command, 'ContactDraft'));

        $this->assertNotNull($digest);
        $this->assertSame('0 9 * * *', $digest->expression);
        $this->assertSame('Europe/London', $digest->timezone);
        $this->assertNotNull($prune, 'incomplete drafts are pruned daily');
    }

    public function test_only_yesterdays_incomplete_drafts_are_listed_with_their_slides(): void
    {
        // Summer: London is UTC+1.
        $this->draftAt('2026-07-09 23:59', 'Too Early');
        $this->draftAt('2026-07-10 00:30', 'Slide Two Person', 2);
        $this->draftAt('2026-07-10 14:00', 'Slide Three Person', 3);
        $this->draftAt('2026-07-10 23:30', 'Send Failed Person', 3, ['send_attempted_at' => now(), 'send_failed' => true]);
        $this->draftAt('2026-07-10 16:00', 'Already Sent', 3, ['status' => 'submitted']);
        $this->draftAt('2026-07-11 00:10', 'Too Late');

        // Finished from another device after midnight: must be left out.
        $this->draftAt('2026-07-10 22:00', 'Finished Later', 2);
        $submission = ContactSubmission::create(['name' => 'Finished Later', 'email' => 'finished-later@example.test', 'phone' => '1', 'message' => 'm', 'services' => []]);
        $submission->forceFill(['created_at' => Carbon::parse('2026-07-11 00:20', 'Europe/London')->utc()])->saveQuietly();

        $this->nowLondon('2026-07-11 09:00');
        $this->artisan('contact:daily-digest')->assertSuccessful();

        $mail = $this->sentDigest();
        $this->assertTrue($mail->hasTo('contact@p23africa.com'));
        $this->assertSame(3, $mail->digest['totals']['incomplete']);
        $this->assertSame(1, $mail->digest['totals']['slide_2']);
        $this->assertSame(1, $mail->digest['totals']['slide_3']);
        $this->assertSame(1, $mail->digest['totals']['send_failed']);
        $this->assertSame("Incomplete enquiries for Friday 10 July 2026 (3 people didn't finish)", $mail->envelope()->subject);
        $this->assertSame('Send Failed Person', $mail->digest['people'][0]['name'], 'most advanced first');

        $html = $mail->render();
        foreach (['Slide Two Person', 'Slide Three Person', 'Send Failed Person', '+234 8031234567', 'Goals of Slide Three Person', '£2,500', '(not reached)', 'Stopped on slide 2', 'Clicked send, but it failed', '/admin/contact/incomplete/'] as $text) {
            $this->assertStringContainsString(e($text), $html, "Missing: {$text}");
        }
        foreach (['Too Early', 'Too Late', 'Already Sent', 'Finished Later'] as $text) {
            $this->assertStringNotContainsString($text, $html);
        }
        $this->assertStringContainsString('00:30', $html, 'times are in London time');
        $this->assertStringNotContainsString('All enquiries', $html, 'sent enquiries are not listed any more');
        $this->assertDoesNotMatchRegularExpression('/[–—]/u', strip_tags($html), 'no dashes in the email');
    }

    public function test_a_quiet_day_still_sends_an_email(): void
    {
        $this->nowLondon('2026-12-15 09:00');
        $this->artisan('contact:daily-digest')->assertSuccessful();

        $mail = $this->sentDigest();
        $this->assertSame('Incomplete enquiries for Monday 14 December 2026 (none)', $mail->envelope()->subject);
        $html = $mail->render();
        $this->assertStringContainsString('Nobody left the contact form unfinished', $html);
        $this->assertStringContainsString('Open Incomplete enquiries', $html);
    }

    public function test_winter_day_boundaries(): void
    {
        // Winter: London is UTC+0.
        $this->draftAt('2026-12-14 00:05', 'Winter Early');
        $this->draftAt('2026-12-14 23:55', 'Winter Late');
        $this->draftAt('2026-12-15 00:01', 'Next Day');

        $this->nowLondon('2026-12-15 09:00');
        $this->artisan('contact:daily-digest')->assertSuccessful();

        $names = array_column($this->sentDigest()->digest['people'], 'name');
        sort($names);
        $this->assertSame(['Winter Early', 'Winter Late'], $names);
    }

    public function test_options_date_recipients_and_dry_run(): void
    {
        $this->draftAt('2026-12-01 10:00', 'Picked Date');

        $this->artisan('contact:daily-digest', ['--date' => '2026-12-01', '--dry-run' => true])
            ->expectsOutputToContain('1 incomplete enquiries')
            ->expectsOutputToContain('Dry run')
            ->assertSuccessful();
        Mail::assertNothingSent();

        $this->artisan('contact:daily-digest', ['--date' => '2026-12-01', '--to' => ['someone@example.test']])->assertSuccessful();
        $mail = $this->sentDigest();
        $this->assertTrue($mail->hasTo('someone@example.test'));
        $this->assertFalse($mail->hasTo('contact@p23africa.com'));

        $this->artisan('contact:daily-digest', ['--date' => 'yesterday-ish'])->assertExitCode(2);
    }
}
