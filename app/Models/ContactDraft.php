<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * A contact form that was started but (maybe) not sent. Saved slide by slide
 * as the visitor presses Next. Kept apart from contact_submissions so that
 * unfinished forms never reach counts or exports. The bridge mirrors it to the
 * Marketing Engine as "contact_drafts", which lists it and turns an abandoned
 * one with an email into a CRM lead.
 */
class ContactDraft extends Model
{
    use Prunable;

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';

    /** Incomplete drafts are deleted after this many days. */
    public const RETENTION_DAYS = 90;

    /** Which form fields belong to which slide. */
    public const STEP_FIELDS = [
        1 => ['name', 'country_code', 'phone', 'company_name', 'email', 'company_website', 'role', 'industry'],
        2 => ['selected_services', 'message', 'expansion_markets', 'referral_source', 'referral_other'],
        3 => ['start_timeline', 'budget_range', 'additional_notes'],
    ];

    public const FIELD_LABELS = [
        'name' => 'Name',
        'country_code' => 'Country code',
        'phone' => 'Phone',
        'company_name' => 'Company',
        'email' => 'Email',
        'company_website' => 'Website or LinkedIn',
        'role' => 'Role',
        'industry' => 'Industry',
        'selected_services' => 'Services',
        'message' => 'Goals',
        'expansion_markets' => 'Expansion markets',
        'referral_source' => 'How they heard about us',
        'referral_other' => 'Referral details',
        'start_timeline' => 'Start timeline',
        'budget_range' => 'Budget (GBP)',
        'additional_notes' => 'Additional notes',
    ];

    public const STEP_TITLES = [
        1 => 'Slide 1: About you',
        2 => 'Slide 2: Your needs',
        3 => 'Slide 3: Readiness and budget',
    ];

    protected $fillable = [
        'draft_key', 'status', 'reached_step', 'send_failed', 'answers',
        'name', 'email', 'phone', 'country_code', 'company_name',
        'contact_submission_id', 'flow_id', 'ip_address', 'user_agent', 'locale',
        'step_2_at', 'step_3_at', 'send_attempted_at', 'last_activity_at',
        'submitted_at', 'followed_up_at', 'followed_up_by',
    ];

    protected $casts = [
        'answers' => 'array',
        'send_failed' => 'boolean',
        'reached_step' => 'integer',
        'step_2_at' => 'datetime',
        'step_3_at' => 'datetime',
        'send_attempted_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'submitted_at' => 'datetime',
        'followed_up_at' => 'datetime',
    ];

    public function submission()
    {
        return $this->belongsTo(ContactSubmission::class, 'contact_submission_id');
    }

    public function followedUpBy()
    {
        return $this->belongsTo(User::class, 'followed_up_by');
    }

    public function scopeIncomplete(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    public function prunable(): Builder
    {
        return static::query()
            ->where('status', self::STATUS_IN_PROGRESS)
            ->where('updated_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function fullPhone(): ?string
    {
        return ContactSubmission::formatPhone($this->country_code, $this->phone);
    }

    /**
     * Slide the visitor was on when they stopped.
     */
    public function stageLabel(): string
    {
        if ($this->isSubmitted()) {
            return 'Submitted';
        }
        if ($this->send_failed) {
            return 'Clicked send, but it failed';
        }
        if ($this->send_attempted_at) {
            return 'Clicked send, but it never arrived';
        }

        return 'Stopped on slide ' . max(1, min(3, (int) $this->reached_step));
    }

    public function statusLabel(): string
    {
        if ($this->isSubmitted()) {
            return 'Submitted later';
        }

        return $this->followed_up_at ? 'Followed up' : 'Incomplete';
    }

    /**
     * Answers grouped by slide, with "reached" telling whether the visitor got there.
     *
     * @return array<int, array{title: string, reached: bool, fields: array<string, string>}>
     */
    public function answersBySlide(): array
    {
        $answers = is_array($this->answers) ? $this->answers : [];
        $slides = [];

        foreach (self::STEP_FIELDS as $step => $fields) {
            $values = is_array($answers['step_' . $step] ?? null) ? $answers['step_' . $step] : [];
            $rows = [];
            foreach ($fields as $field) {
                $value = $values[$field] ?? null;
                if (is_array($value)) {
                    $value = implode(', ', array_filter(array_map('strval', $value)));
                }
                if ($field === 'budget_range' && $value !== null && $value !== '' && is_numeric($value)) {
                    $value = '£' . number_format((float) $value);
                }
                if ($value === null || $value === '' || $field === 'country_code') {
                    continue;
                }
                if ($field === 'phone') {
                    $value = ContactSubmission::formatPhone($values['country_code'] ?? null, (string) $value);
                }
                $rows[self::FIELD_LABELS[$field]] = (string) $value;
            }

            $slides[$step] = [
                'title' => self::STEP_TITLES[$step],
                'reached' => $step === 1 || $this->reached_step >= $step,
                'saved' => $values !== [],
                'fields' => $rows,
            ];
        }

        return $slides;
    }

    /**
     * Close off drafts whose email later sent a real enquiry (e.g. from another device).
     */
    public static function markSubmittedByEmail(): int
    {
        $closed = 0;

        static::query()
            ->incomplete()
            ->whereNotNull('email')
            ->orderBy('id')
            ->chunkById(200, function ($drafts) use (&$closed) {
                foreach ($drafts as $draft) {
                    if ($draft->closeIfSubmittedByEmail()) {
                        $closed++;
                    }
                }
            });

        return $closed;
    }

    /**
     * Mark this draft submitted if its email sent a real enquiry after the draft began.
     */
    public function closeIfSubmittedByEmail(): bool
    {
        if ($this->isSubmitted() || !$this->email) {
            return false;
        }

        $submission = ContactSubmission::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($this->email)])
            ->where('created_at', '>=', ($this->created_at ?? now())->copy()->subMinute())
            ->orderBy('id')
            ->first();

        if (!$submission) {
            return false;
        }

        $this->markSubmitted($submission);

        return true;
    }

    public function markSubmitted(ContactSubmission $submission): void
    {
        $this->forceFill([
            'status' => self::STATUS_SUBMITTED,
            'send_failed' => false,
            'contact_submission_id' => $submission->id,
            'submitted_at' => $submission->created_at ?? now(),
        ])->save();
    }
}
