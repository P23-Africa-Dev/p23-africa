<?php

namespace App\Console\Commands;

use App\Mail\ContactDailyDigestMail;
use App\Models\ContactDraft;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Emails the previous day's incomplete contact enquiries: visitors who moved
 * past at least one slide of the contact form but never sent it.
 * Scheduled for 09:00 London time in routes/console.php.
 */
class SendContactDigestCommand extends Command
{
    protected $signature = 'contact:daily-digest
        {--date= : Day to report on (YYYY-MM-DD, London time). Defaults to yesterday.}
        {--to=* : Send to these addresses instead of the configured recipients.}
        {--dry-run : Show the summary without sending the email.}';

    protected $description = "Email yesterday's incomplete contact enquiries (people who started the form but didn't send it)";

    public function handle(): int
    {
        $timezone = config('services.contact_digest.timezone', 'Europe/London');

        try {
            $day = $this->option('date')
                ? CarbonImmutable::createFromFormat('!Y-m-d', $this->option('date'), $timezone)
                : CarbonImmutable::now($timezone)->subDay()->startOfDay();
        } catch (\Throwable $e) {
            $day = false;
        }

        if (!$day) {
            $this->error('Invalid --date. Use YYYY-MM-DD.');

            return self::INVALID;
        }

        // Stored timestamps are in the app timezone (UTC); convert the London day to it.
        $appTimezone = config('app.timezone', 'UTC');
        $from = $day->startOfDay()->setTimezone($appTimezone);
        $until = $day->addDay()->startOfDay()->setTimezone($appTimezone);

        // Anyone who finished later (even after midnight) is not incomplete any more.
        ContactDraft::markSubmittedByEmail();

        $digest = $this->buildDigest($day, $from, $until);

        $this->info(sprintf(
            '%s: %d incomplete enquiries (%d stopped on slide 2, %d stopped on slide 3, %d had send fail).',
            $day->format('D j M Y'),
            $digest['totals']['incomplete'],
            $digest['totals']['slide_2'],
            $digest['totals']['slide_3'],
            $digest['totals']['send_failed']
        ));

        if ($this->option('dry-run')) {
            $this->line('Dry run: no email sent.');

            return self::SUCCESS;
        }

        $recipients = $this->option('to') ?: config('services.contact_digest.recipients', []);
        $recipients = array_values(array_filter(array_map('trim', (array) $recipients)));

        if ($recipients === []) {
            $this->error('No recipients configured (CONTACT_DIGEST_RECIPIENTS).');

            return self::FAILURE;
        }

        try {
            Mail::to($recipients)->send(new ContactDailyDigestMail($digest));
        } catch (\Throwable $e) {
            Log::error('Contact daily digest could not be sent', ['error' => $e->getMessage()]);
            $this->error('Sending failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Digest sent to ' . implode(', ', $recipients) . '.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDigest(CarbonImmutable $day, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $timezone = $day->getTimezone();

        $drafts = ContactDraft::query()
            ->incomplete()
            ->where('last_activity_at', '>=', $from)
            ->where('last_activity_at', '<', $until)
            ->get()
            ->sortBy([
                fn (ContactDraft $a, ContactDraft $b) => ($b->send_attempted_at ? 1 : 0) <=> ($a->send_attempted_at ? 1 : 0),
                fn (ContactDraft $a, ContactDraft $b) => $b->reached_step <=> $a->reached_step,
                fn (ContactDraft $a, ContactDraft $b) => $a->last_activity_at <=> $b->last_activity_at,
            ])
            ->values();

        $people = $drafts->map(fn (ContactDraft $d) => [
            'id' => $d->id,
            'name' => $d->name ?: 'No name given',
            'company' => $d->company_name,
            'email' => $d->email,
            'phone' => $d->fullPhone(),
            'stage' => $d->stageLabel(),
            'reached_step' => $d->reached_step,
            'send_failed' => $d->send_failed || $d->send_attempted_at,
            'started' => $d->created_at?->copy()->setTimezone($timezone)->format('H:i'),
            'last_active' => $d->last_activity_at?->copy()->setTimezone($timezone)->format('H:i'),
            'followed_up' => (bool) $d->followed_up_at,
            'slides' => $d->answersBySlide(),
            'url' => route('admin.contact.drafts.show', $d->id),
        ])->all();

        $sendFailed = $drafts->filter(fn (ContactDraft $d) => $d->send_attempted_at !== null)->count();

        return [
            'date_label' => $day->format('l j F Y'),
            'timezone' => $timezone->getName(),
            'people' => $people,
            'totals' => [
                'incomplete' => $drafts->count(),
                'send_failed' => $sendFailed,
                'slide_3' => $drafts->filter(fn (ContactDraft $d) => !$d->send_attempted_at && $d->reached_step >= 3)->count(),
                'slide_2' => $drafts->filter(fn (ContactDraft $d) => !$d->send_attempted_at && $d->reached_step < 3)->count(),
            ],
            'admin_url' => route('admin.contact.drafts.index'),
        ];
    }
}
