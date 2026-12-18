<?php

namespace App\Models;

use App\Models\Concerns\RecordsVisitorIds;
use App\Support\QuizAssessment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * A readiness assessment that was started but (maybe) not finished. Saved step
 * by step as the visitor moves on, like ContactDraft. Kept apart from
 * quiz_submissions so unfinished assessments never count as finished ones. The
 * bridge mirrors it to the Marketing Engine as "quiz_drafts", which lists it and
 * turns an abandoned one with an email into a CRM lead.
 *
 * Steps follow the page's "N of 8": 1 = business profile, 2..8 = categories 1..7.
 */
class QuizDraft extends Model
{
    use Prunable, RecordsVisitorIds;

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';

    public const TOTAL_STEPS = 8;

    /** Unfinished assessments are deleted after this many days. */
    public const RETENTION_DAYS = 90;

    public const PROFILE_FIELDS = [
        'full_name' => 'Full name',
        'email' => 'Work email',
        'phone' => 'Phone',
        'company_name' => 'Company',
        'website' => 'Website',
        'role' => 'Role',
        'industry' => 'Industry',
        'target_markets' => 'Target markets',
        'expansion_plans' => 'Expansion plans',
    ];

    protected $fillable = [
        'draft_key', 'status', 'reached_step', 'submit_failed', 'answers', 'cat5_na',
        'full_name', 'email', 'phone', 'company_name',
        'quiz_submission_id', 'ip_address', 'user_agent', 'locale',
        'submit_attempted_at', 'last_activity_at', 'submitted_at', 'followed_up_at', 'followed_up_by',
    ];

    protected $casts = [
        'answers' => 'array',
        'cat5_na' => 'boolean',
        'submit_failed' => 'boolean',
        'reached_step' => 'integer',
        'submit_attempted_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'submitted_at' => 'datetime',
        'followed_up_at' => 'datetime',
    ];

    public function submission()
    {
        return $this->belongsTo(QuizSubmission::class, 'quiz_submission_id');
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

    /** How many of the 14 questions have an answer saved (Category 5 counts as answered when marked N/A). */
    public function answeredCount(): int
    {
        $answers = $this->questionAnswers();
        $count = 0;
        foreach (QuizAssessment::questionIds() as $id) {
            if (array_key_exists($id, $answers) || ($this->cat5_na && in_array($id, QuizAssessment::optionalQuestionIds(), true))) {
                $count++;
            }
        }

        return $count;
    }

    /** @return array<string, int> */
    public function questionAnswers(): array
    {
        $answers = is_array($this->answers) ? ($this->answers['questions'] ?? []) : [];

        return array_filter($answers, fn ($v) => $v !== null && $v !== '');
    }

    /** @return array<string, mixed> */
    public function profile(): array
    {
        return is_array($this->answers) ? ($this->answers['profile'] ?? []) : [];
    }

    /** Where the visitor was when they stopped. */
    public function stageLabel(): string
    {
        if ($this->isSubmitted()) {
            return 'Finished';
        }
        if ($this->submit_failed) {
            return 'Clicked View Results, but it failed';
        }
        if ($this->submit_attempted_at) {
            return 'Clicked View Results, but it never arrived';
        }

        $step = max(1, min(self::TOTAL_STEPS, (int) $this->reached_step));
        if ($step === 1) {
            return 'Stopped on the business profile';
        }

        return 'Stopped on step '.$step.' of '.self::TOTAL_STEPS.' ('.QuizAssessment::categoryTitle($step - 1, 'en').')';
    }

    public function statusLabel(): string
    {
        if ($this->isSubmitted()) {
            return 'Finished later';
        }

        return $this->followed_up_at ? 'Followed up' : 'Incomplete';
    }

    /**
     * The categories with each saved answer, for the admin page.
     *
     * @return list<array{id: int, title: string, reached: bool, na: bool, questions: list<array{text: string, answer: ?string, value: ?int}>}>
     */
    public function answersByCategory(): array
    {
        $answers = $this->questionAnswers();
        $rows = [];
        foreach (QuizAssessment::categories() as $category) {
            $questions = [];
            foreach ($category['questions'] as $id) {
                $value = array_key_exists($id, $answers) ? (int) $answers[$id] : null;
                $questions[] = [
                    'text' => QuizAssessment::questionText($id, 'en'),
                    'value' => $value,
                    'answer' => $value === null ? null : QuizAssessment::answerLabel($value, 'en'),
                ];
            }
            $rows[] = [
                'id' => $category['id'],
                'title' => QuizAssessment::categoryTitle($category['id'], 'en'),
                'reached' => $this->isSubmitted() || $this->reached_step >= $category['id'] + 1,
                'na' => ! empty($category['isOptionalNA']) && $this->cat5_na,
                'questions' => $questions,
            ];
        }

        return $rows;
    }

    /** Close off drafts whose email later finished an assessment (e.g. from another device). */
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

    /** Mark this draft finished if its email finished an assessment after the draft began. */
    public function closeIfSubmittedByEmail(): bool
    {
        if ($this->isSubmitted() || ! $this->email) {
            return false;
        }

        // The submission made from this very draft wins. Otherwise only an assessment the
        // same person finished after this draft began counts, so an older one (e.g. before a
        // retake) never closes a new attempt that has not been submitted yet.
        $submission = QuizSubmission::query()->where('draft_key', $this->draft_key)->orderBy('id')->first()
            ?? QuizSubmission::query()
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($this->email)])
                ->where('created_at', '>=', $this->created_at ?? now())
                ->orderBy('id')
                ->first();

        if (! $submission) {
            return false;
        }

        $this->markSubmitted($submission);

        return true;
    }

    public function markSubmitted(QuizSubmission $submission): void
    {
        $this->forceFill([
            'status' => self::STATUS_SUBMITTED,
            'submit_failed' => false,
            'quiz_submission_id' => $submission->id,
            'submitted_at' => $submission->created_at ?? now(),
        ])->save();
    }
}
