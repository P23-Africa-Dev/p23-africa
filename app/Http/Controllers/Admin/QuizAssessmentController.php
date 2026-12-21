<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuizDraft;
use App\Models\QuizSubmission;
use App\Support\QuizAssessment;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Finished African Market Entry Readiness Assessments.
 */
class QuizAssessmentController extends Controller
{
    public function index(Request $request)
    {
        $query = QuizSubmission::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $tiers = collect(config('quiz_assessment.tiers'))->mapWithKeys(fn ($t) => [$t['id'] => QuizAssessment::tierFor($t['minPct'], 'en')['name']])->all();
        if (array_key_exists($request->input('tier'), $tiers)) {
            $query->where('tier_id', $request->input('tier'));
        }
        if ($from = $this->date($request->input('date_from'))) {
            $query->where('created_at', '>=', $from->startOfDay());
        }
        if ($to = $this->date($request->input('date_to'))) {
            $query->where('created_at', '<=', $to->endOfDay());
        }

        $submissions = $query->latest('id')->paginate(25)->withQueryString();

        $stats = [
            'total' => QuizSubmission::count(),
            'last_7' => QuizSubmission::where('created_at', '>=', now()->subDays(7))->count(),
            'average' => (int) round((float) QuizSubmission::avg('percentage')),
            'incomplete' => QuizDraft::incomplete()->whereNull('followed_up_at')->count(),
        ];

        return view('admin.quiz.index', compact('submissions', 'stats', 'tiers'));
    }

    public function show(QuizSubmission $submission)
    {
        $answers = is_array($submission->answers) ? $submission->answers : [];
        $categories = [];
        foreach (QuizAssessment::categories() as $category) {
            $scored = collect($submission->category_scores ?? [])->firstWhere('id', $category['id']) ?? [];
            $categories[] = [
                'id' => $category['id'],
                'title' => QuizAssessment::categoryTitle($category['id'], 'en'),
                'score' => $scored['score'] ?? null,
                'band' => $scored['band'] ?? 'na',
                'headline' => $scored['headline'] ?? '',
                'reached' => true,
                'na' => ! empty($category['isOptionalNA']) && $submission->cat5_na,
                'questions' => array_map(fn (string $id) => [
                    'text' => QuizAssessment::questionText($id, 'en'),
                    'value' => array_key_exists($id, $answers) ? (int) $answers[$id] : null,
                    'answer' => array_key_exists($id, $answers) ? QuizAssessment::answerLabel((int) $answers[$id], 'en') : null,
                ], $category['questions']),
            ];
        }

        return view('admin.quiz.show', compact('submission', 'categories'));
    }

    private function date(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
