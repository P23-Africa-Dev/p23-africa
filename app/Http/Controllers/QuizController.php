<?php

namespace App\Http\Controllers;

use App\Mail\ChallengeResult;
use App\Mail\ChallengeSubmission;
use App\Models\QuizDraft;
use App\Models\QuizSubmission;
use App\Support\BotDetector;
use App\Support\QuizAssessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * African Market Entry Readiness Assessment (/quiz/start).
 *
 * saveDraft:        every step is saved as the visitor moves on (QuizDraft).
 * submitChallenge:  the finished assessment is scored, stored (QuizSubmission),
 *                   and emailed to the team and to the visitor.
 */
class QuizController extends Controller
{
    /** Hidden field people never see or fill; bots that fill every input do. */
    public const HONEYPOT = 'company_fax';

    private const PROFILE_FIELDS = ['full_name', 'email', 'phone', 'company_name', 'website', 'role', 'industry', 'target_markets', 'expansion_plans'];

    /**
     * Save the steps a visitor has moved past. Not a finished assessment: it
     * only becomes one when "View My Results" succeeds. Always returns 204.
     */
    public function saveDraft(Request $request)
    {
        if (BotDetector::isBot($request) || filled($request->input(self::HONEYPOT))) {
            return response()->noContent();
        }

        $input = $this->normalizedInput($request);
        $rules = [
            'draft_key' => ['required', 'uuid'],
            'reached_step' => ['required', 'integer', 'between:1,'.QuizDraft::TOTAL_STEPS],
            'submit_attempted' => ['nullable', 'boolean'],
            'submit_failed' => ['nullable', 'boolean'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:2048'],
            'role' => ['nullable', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:255'],
            'target_markets' => ['nullable', 'array', 'max:20'],
            'target_markets.*' => ['string', Rule::in(QuizAssessment::markets())],
            'expansion_plans' => ['nullable', 'string', 'max:3000'],
            'cat5_na' => ['nullable', 'boolean'],
            'answers' => ['nullable', 'array'],
        ];
        foreach (QuizAssessment::questionIds() as $id) {
            $rules['answers.'.$id] = ['nullable', 'integer', Rule::in(config('quiz_assessment.answer_values'))];
        }

        $validator = Validator::make($input, $rules);
        if ($validator->fails()) {
            return response()->noContent();
        }

        $data = $validator->validated();
        $reached = (int) $data['reached_step'];
        $attempted = ! empty($data['submit_attempted']);

        try {
            $draft = QuizDraft::firstOrNew(['draft_key' => $data['draft_key']]);
            if ($draft->isSubmitted()) {
                return response()->noContent();
            }

            $profile = array_intersect_key($data, array_flip(self::PROFILE_FIELDS));
            if (empty($profile['full_name']) && empty($profile['email']) && ! $draft->exists) {
                return response()->noContent();
            }
            $questions = array_filter(
                array_intersect_key($data['answers'] ?? [], array_flip(QuizAssessment::questionIds())),
                fn ($v) => $v !== null
            );

            $now = now();
            $draft->fill([
                'status' => QuizDraft::STATUS_IN_PROGRESS,
                'answers' => ['profile' => $profile, 'questions' => array_map('intval', $questions)],
                'cat5_na' => (bool) ($data['cat5_na'] ?? false),
                'reached_step' => max((int) ($draft->reached_step ?? 1), $reached, $attempted ? QuizDraft::TOTAL_STEPS : 1),
                'full_name' => $profile['full_name'] ?? $draft->full_name,
                'email' => isset($profile['email']) ? mb_strtolower($profile['email']) : $draft->email,
                'phone' => $profile['phone'] ?? $draft->phone,
                'company_name' => $profile['company_name'] ?? $draft->company_name,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
                'locale' => app()->getLocale(),
                'last_activity_at' => $now,
            ]);
            if ($attempted) {
                $draft->submit_attempted_at = $now;
            }
            if (array_key_exists('submit_failed', $data) && $data['submit_failed'] !== null) {
                $draft->submit_failed = (bool) $data['submit_failed'];
            }
            $draft->save();

            // A save that arrives after the assessment was already finished must not reopen it.
            if ($attempted) {
                $draft->closeIfSubmittedByEmail();
            }
        } catch (\Throwable $e) {
            Log::warning('Quiz draft could not be saved', ['error' => $e->getMessage()]);
        }

        return response()->noContent();
    }

    public function submitChallenge(Request $request): JsonResponse
    {
        $input = $this->normalizedInput($request);
        $validated = $this->validateSubmission($input);

        $locale = app()->getLocale();
        $cat5NA = (bool) ($validated['cat5_na'] ?? false);
        $answers = [];
        foreach (QuizAssessment::questionIds() as $id) {
            if ($cat5NA && in_array($id, QuizAssessment::optionalQuestionIds(), true)) {
                continue;
            }
            $answers[$id] = (int) $validated['answers'][$id];
        }

        // Stored and sent to the team in English; shown and emailed to the visitor in their language.
        $result = QuizAssessment::score($answers, $cat5NA, 'en');
        $visitorResult = $locale === 'en' ? $result : QuizAssessment::score($answers, $cat5NA, $locale);

        // Bots that filled the hidden field get a normal-looking answer, and nothing is saved or sent.
        if (filled($request->input(self::HONEYPOT)) || BotDetector::isBot($request)) {
            return $this->resultResponse(null, $visitorResult);
        }

        $lowest = $result['lowest_category'];
        $record = [
            'draft_key' => $validated['draft_key'] ?? null,
            'full_name' => $validated['full_name'],
            'email' => mb_strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'company_name' => $validated['company_name'],
            'website' => $validated['website'] ?? null,
            'role' => $validated['role'] ?? null,
            'industry' => $validated['industry'] ?? null,
            'target_markets' => array_values(array_unique($validated['target_markets'] ?? [])),
            'expansion_plans' => $validated['expansion_plans'] ?? null,
            'answers' => $answers,
            'cat5_na' => $cat5NA,
            'total_score' => $result['total_score'],
            'max_score' => $result['max_score'],
            'percentage' => $result['percentage'],
            'tier_id' => $result['tier']['id'],
            'tier_name' => $result['tier']['name'],
            'biggest_risk_category' => $result['priority_gap'] ? $lowest['title'].' ('.$lowest['score'].'/6)' : null,
            'category_scores' => array_map(fn (array $c) => array_intersect_key($c, array_flip(['id', 'title', 'score', 'band', 'headline', 'nextStep'])), $result['categories']),
            'locale' => $locale,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
        ];

        $submission = null;
        try {
            $submission = QuizSubmission::create($record);
        } catch (\Throwable $e) {
            report($e);
        }

        if ($submission) {
            $this->closeDrafts($record['draft_key'], $submission);
        }

        $this->sendEmailsAfterResponse($record, $result, $visitorResult, $submission, $locale);

        return $this->resultResponse($submission, $visitorResult);
    }

    private function validateSubmission(array $input): array
    {
        $rules = [
            'draft_key' => ['nullable', 'uuid'],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company_name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'role' => ['nullable', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:255'],
            'target_markets' => ['nullable', 'array', 'max:20'],
            'target_markets.*' => ['string', Rule::in(QuizAssessment::markets())],
            'expansion_plans' => ['nullable', 'string', 'max:3000'],
            'cat5_na' => ['nullable', 'boolean'],
            'answers' => ['required', 'array'],
        ];
        $cat5NA = filter_var($input['cat5_na'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $values = config('quiz_assessment.answer_values');
        foreach (QuizAssessment::questionIds() as $id) {
            $optional = $cat5NA && in_array($id, QuizAssessment::optionalQuestionIds(), true);
            $rules['answers.'.$id] = [$optional ? 'nullable' : 'required', 'integer', Rule::in($values)];
        }

        $validator = Validator::make($input, $rules, [
            'website.url' => __('quiz_assessment.ui.error_website'),
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    /**
     * Trimmed strings, empty fields as null, and a website typed without
     * http(s):// (www.company.com) gets https:// added. Other schemes are left
     * as typed so validation rejects them.
     */
    private function normalizedInput(Request $request): array
    {
        $clean = function ($value) use (&$clean) {
            if (is_array($value)) {
                return array_map($clean, $value);
            }
            if (is_string($value)) {
                $value = trim($value);

                return $value === '' ? null : $value;
            }

            return $value;
        };
        $input = $clean($request->all());

        if (is_string($input['website'] ?? null) && ! preg_match('/^[a-z][a-z0-9+.\-]*:/i', $input['website'])) {
            $input['website'] = 'https://'.ltrim($input['website'], '/');
        }
        if (isset($input['target_markets']) && is_array($input['target_markets'])) {
            $input['target_markets'] = array_values(array_filter($input['target_markets'], fn ($v) => $v !== null));
        }

        return $input;
    }

    private function closeDrafts(?string $draftKey, QuizSubmission $submission): void
    {
        try {
            if (is_string($draftKey) && Str::isUuid($draftKey)) {
                $draft = QuizDraft::where('draft_key', $draftKey)->first();
                if ($draft && ! $draft->isSubmitted()) {
                    $draft->markSubmitted($submission);
                }
            }

            QuizDraft::query()
                ->incomplete()
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($submission->email)])
                ->get()
                ->each(fn (QuizDraft $draft) => $draft->markSubmitted($submission));
        } catch (\Throwable $e) {
            Log::warning('Quiz draft could not be closed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Both emails go out after the visitor already has their scorecard, so a
     * slow mail server never keeps them waiting. (This app has no queue worker;
     * terminating callbacks run in the same request, after the response is sent.)
     */
    private function sendEmailsAfterResponse(array $record, array $result, array $visitorResult, ?QuizSubmission $submission, string $locale): void
    {
        $notify = (string) config('quiz_assessment.notify_email');
        $team = array_merge($record, [
            'tier' => $result['tier'],
            'saved' => $submission !== null,
            'submission_id' => $submission?->id,
            'admin_url' => $submission ? url('/admin/quiz-assessments/'.$submission->id) : null,
        ]);
        $visitor = array_merge($record, [
            'tier' => $visitorResult['tier'],
            'tier_name' => $visitorResult['tier']['name'],
            'category_scores' => $visitorResult['categories'],
            'lowest_category' => $visitorResult['lowest_category'],
            'priority_gap' => $visitorResult['priority_gap'],
            'contact_url' => $submission?->bookingUrl() ?? locale_route('contact'),
        ]);

        // At most a few result emails to one address per hour, so the form cannot be used to flood someone's inbox.
        $sendToVisitor = RateLimiter::attempt(
            'quiz-result-mail:'.sha1($record['email']),
            (int) config('quiz_assessment.result_emails_per_hour', 3),
            fn () => true,
            3600
        );

        // Runs once, even where one app instance serves several requests (tests, long-running workers).
        $sent = false;
        app()->terminating(function () use (&$sent, $notify, $team, $visitor, $record, $locale, $sendToVisitor) {
            if ($sent) {
                return;
            }
            $sent = true;

            try {
                Mail::to($notify)->send(new ChallengeSubmission($team));
            } catch (\Throwable $e) {
                report($e);
            }

            if (! $sendToVisitor) {
                Log::info('Quiz result email skipped: hourly limit for this address reached');

                return;
            }
            try {
                Mail::to($record['email'])->locale($locale)->send(new ChallengeResult($visitor));
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    private function resultResponse(?QuizSubmission $submission, array $result): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'submission_id' => $submission?->id,
            // Opens the pre-filled call booking; falls back to the contact form if the save failed.
            'booking_url' => $submission?->bookingUrl(),
            'result' => $result,
        ]);
    }
}
