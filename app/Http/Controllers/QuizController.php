<?php

namespace App\Http\Controllers;

use App\Mail\ChallengeResult;
use App\Mail\ChallengeSubmission;
use App\Models\QuizSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class QuizController extends Controller
{
    public function submitChallenge(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'company_name' => 'required|string|max:255',
            'website' => 'nullable|string|max:2048',
            'role' => 'nullable|string|max:255',
            'industry' => 'nullable|string|max:255',
            'target_markets' => 'nullable|array',
            'target_markets.*' => 'string|max:100',
            'expansion_plans' => 'nullable|string|max:3000',
            'cat5_na' => 'boolean',
            'answers' => 'required|array',
            'answers.q1_1' => 'required|integer|min:0|max:3',
            'answers.q1_2' => 'required|integer|min:0|max:3',
            'answers.q2_1' => 'required|integer|min:0|max:3',
            'answers.q2_2' => 'required|integer|min:0|max:3',
            'answers.q3_1' => 'required|integer|min:0|max:3',
            'answers.q3_2' => 'required|integer|min:0|max:3',
            'answers.q4_1' => 'required|integer|min:0|max:3',
            'answers.q4_2' => 'required|integer|min:0|max:3',
            'answers.q5_1' => 'nullable|integer|min:0|max:3',
            'answers.q5_2' => 'nullable|integer|min:0|max:3',
            'answers.q6_1' => 'required|integer|min:0|max:3',
            'answers.q6_2' => 'required|integer|min:0|max:3',
            'answers.q7_1' => 'required|integer|min:0|max:3',
            'answers.q7_2' => 'required|integer|min:0|max:3',
        ]);

        $cat5NA = (bool) ($validated['cat5_na'] ?? false);
        $answers = $validated['answers'];

        if (!$cat5NA && (!isset($answers['q5_1']) || !isset($answers['q5_2']))) {
            return response()->json([
                'message' => 'Please answer Category 5 questions or mark Category 5 as not applicable.',
            ], 422);
        }

        $categories = config('quiz_assessment.categories', []);
        $tiers = config('quiz_assessment.tiers', []);

        $totalScore = 0;
        $maxScore = $cat5NA ? 36 : 42;
        $categoryScores = [];
        $lowestCategory = null;

        foreach ($categories as $cat) {
            $isNA = !empty($cat['isOptionalNA']) && $cat5NA;
            if ($isNA) {
                $score = null;
                $band = 'na';
            } else {
                $score = 0;
                foreach ($cat['questions'] as $q) {
                    $score += (int) ($answers[$q['id']] ?? 0);
                }
                $totalScore += $score;
                $band = $score <= 2 ? 'red' : ($score <= 4 ? 'amber' : 'green');
            }

            $entry = [
                'id' => $cat['id'],
                'title' => $cat['title'],
                'score' => $score,
                'band' => $band,
                'headline' => $cat['feedback'][$band]['headline'] ?? '',
                'nextStep' => $cat['feedback'][$band]['nextStep'] ?? '',
            ];
            $categoryScores[] = $entry;

            if ($score !== null && ($lowestCategory === null || $score < $lowestCategory['score'])) {
                $lowestCategory = $entry;
            }
        }

        $percentage = (int) round(($totalScore / $maxScore) * 100);
        $tier = $tiers[3];
        foreach ($tiers as $candidate) {
            if ($percentage >= $candidate['minPct'] && $percentage <= $candidate['maxPct']) {
                $tier = $candidate;
                break;
            }
        }

        $recordData = [
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'company_name' => $validated['company_name'],
            'website' => $validated['website'] ?? null,
            'role' => $validated['role'] ?? null,
            'industry' => $validated['industry'] ?? null,
            'target_markets' => array_values($validated['target_markets'] ?? []),
            'expansion_plans' => $validated['expansion_plans'] ?? null,
            'answers' => $answers,
            'cat5_na' => $cat5NA,
            'total_score' => $totalScore,
            'max_score' => $maxScore,
            'percentage' => $percentage,
            'tier_id' => $tier['id'],
            'tier_name' => $tier['name'],
            'biggest_risk_category' => $lowestCategory ? ($lowestCategory['title'] . ' (' . $lowestCategory['score'] . '/6)') : null,
            'category_scores' => $categoryScores,
            'locale' => app()->getLocale(),
            'ip_address' => $request->ip(),
        ];

        $submissionId = null;
        try {
            $submission = QuizSubmission::create($recordData);
            $submissionId = $submission->id;
        } catch (\Throwable $e) {
            report($e);
        }

        $mailPayload = array_merge($recordData, [
            'name' => $recordData['full_name'],
            'label' => $tier['name'],
            'tier' => $tier,
            'lowest_category' => $lowestCategory,
        ]);

        try {
            Mail::to('contact@p23africa.com')->send(new ChallengeSubmission($mailPayload));
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            Mail::to($recordData['email'])->send(new ChallengeResult($mailPayload));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'status' => 'ok',
            'submission_id' => $submissionId,
            'total_score' => $totalScore,
            'max_score' => $maxScore,
            'percentage' => $percentage,
            'tier' => $tier,
        ]);
    }
}
