<?php

namespace App\Support;

/**
 * The African Market Entry Readiness Assessment: its questions in a given
 * language, and the one place answers are scored. The quiz page, the stored
 * record and both emails all use what this class returns, so they always agree.
 *
 * Structure and thresholds: config/quiz_assessment.php
 * Words: lang/{locale}/quiz_assessment.php
 */
final class QuizAssessment
{
    public const POINTS_PER_QUESTION = 3;

    /** @return list<array{id: int, isOptionalNA: bool, questions: list<string>}> */
    public static function categories(): array
    {
        return config('quiz_assessment.categories', []);
    }

    /** @return list<string> every question id, in order */
    public static function questionIds(): array
    {
        return array_merge(...array_map(fn (array $c) => $c['questions'], self::categories()));
    }

    /** @return list<string> */
    public static function optionalQuestionIds(): array
    {
        $ids = [];
        foreach (self::categories() as $category) {
            if (! empty($category['isOptionalNA'])) {
                $ids = array_merge($ids, $category['questions']);
            }
        }

        return $ids;
    }

    /** @return list<string> */
    public static function markets(): array
    {
        return config('quiz_assessment.markets', []);
    }

    public static function maxScore(bool $optionalNA): int
    {
        $max = 0;
        foreach (self::categories() as $category) {
            if ($optionalNA && ! empty($category['isOptionalNA'])) {
                continue;
            }
            $max += count($category['questions']) * self::POINTS_PER_QUESTION;
        }

        return $max;
    }

    public static function categoryMax(array $category): int
    {
        return count($category['questions']) * self::POINTS_PER_QUESTION;
    }

    public static function band(?int $score): string
    {
        if ($score === null) {
            return 'na';
        }
        $bands = config('quiz_assessment.bands');

        return $score <= $bands['red'] ? 'red' : ($score <= $bands['amber'] ? 'amber' : 'green');
    }

    /** The tier (with its words in $locale) that a whole-number percentage falls in. */
    public static function tierFor(int $percentage, ?string $locale = null): array
    {
        $tiers = config('quiz_assessment.tiers', []);
        $tier = $percentage < $tiers[0]['minPct'] ? $tiers[0] : $tiers[count($tiers) - 1];
        foreach ($tiers as $candidate) {
            if ($percentage >= $candidate['minPct'] && $percentage <= $candidate['maxPct']) {
                $tier = $candidate;
                break;
            }
        }

        return self::tierWords($tier, $locale);
    }

    /**
     * Score a finished assessment.
     *
     * @param  array<string, int|null>  $answers  question id => 0..3
     * @return array{total_score: int, max_score: int, percentage: int, tier: array, categories: list<array>, lowest_category: ?array, priority_gap: bool}
     */
    public static function score(array $answers, bool $optionalNA, ?string $locale = null): array
    {
        $total = 0;
        $categories = [];
        $lowest = null;

        foreach (self::categories() as $category) {
            $skipped = $optionalNA && ! empty($category['isOptionalNA']);
            $score = null;
            if (! $skipped) {
                $score = 0;
                foreach ($category['questions'] as $questionId) {
                    $score += (int) ($answers[$questionId] ?? 0);
                }
                $total += $score;
            }

            $band = self::band($score);
            $words = self::categoryWords($category['id'], $locale);
            $feedback = $words['feedback'][$band] ?? ['headline' => '', 'feedback' => '', 'nextStep' => ''];

            $entry = [
                'id' => $category['id'],
                'title' => $words['title'],
                'score' => $score,
                'max' => self::categoryMax($category),
                'band' => $band,
                'headline' => $feedback['headline'] ?? '',
                'feedback' => $feedback['feedback'] ?? '',
                'nextStep' => $feedback['nextStep'] ?? '',
            ];
            $categories[] = $entry;

            // The first of equally low categories wins, so the result is the same every time.
            if ($score !== null && ($lowest === null || $score < $lowest['score'])) {
                $lowest = $entry;
            }
        }

        $max = self::maxScore($optionalNA);
        $percentage = $max > 0 ? (int) round($total / $max * 100) : 0;

        return [
            'total_score' => $total,
            'max_score' => $max,
            'percentage' => $percentage,
            'tier' => self::tierFor($percentage, $locale),
            'categories' => $categories,
            'lowest_category' => $lowest,
            // A real risk only when the weakest category is red or amber.
            'priority_gap' => $lowest !== null && $lowest['band'] !== 'green',
        ];
    }

    /**
     * Everything the quiz page needs, in $locale: markets, answer options,
     * categories with their questions, and the words of the page itself.
     */
    public static function definition(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $marketNames = self::words('markets', $locale);
        $options = self::words('score_options', $locale);

        return [
            'locale' => $locale,
            'markets' => array_map(fn (string $value) => [
                'value' => $value,
                'label' => $marketNames[$value] ?? $value,
            ], self::markets()),
            'score_options' => array_map(fn (int $value) => [
                'value' => $value,
                'label' => $options[$value]['label'] ?? (string) $value,
                'desc' => $options[$value]['desc'] ?? '',
            ], config('quiz_assessment.answer_values', [0, 1, 2, 3])),
            'categories' => array_map(function (array $category) use ($locale) {
                $words = self::categoryWords($category['id'], $locale);

                return [
                    'id' => $category['id'],
                    'isOptionalNA' => (bool) ($category['isOptionalNA'] ?? false),
                    'title' => $words['title'],
                    'questions' => array_map(fn (string $id) => [
                        'id' => $id,
                        'text' => $words['questions'][$id] ?? $id,
                    ], $category['questions']),
                ];
            }, self::categories()),
            'max_score' => self::maxScore(false),
            'max_score_na' => self::maxScore(true),
            'ui' => self::words('ui', $locale),
        ];
    }

    /** Display name of a stored market value, in $locale. */
    public static function marketLabel(string $value, ?string $locale = null): string
    {
        return self::words('markets', $locale)[$value] ?? $value;
    }

    /** Title of a category, in $locale. */
    public static function categoryTitle(int $id, ?string $locale = null): string
    {
        return self::categoryWords($id, $locale)['title'];
    }

    /** Text of a question, in $locale. */
    public static function questionText(string $questionId, ?string $locale = null): string
    {
        foreach (self::categories() as $category) {
            if (in_array($questionId, $category['questions'], true)) {
                return self::categoryWords($category['id'], $locale)['questions'][$questionId] ?? $questionId;
            }
        }

        return $questionId;
    }

    /** Label of an answer value (0..3), in $locale. */
    public static function answerLabel(?int $value, ?string $locale = null): string
    {
        if ($value === null) {
            return '';
        }

        return self::words('score_options', $locale)[$value]['label'] ?? (string) $value;
    }

    private static function categoryWords(int $id, ?string $locale): array
    {
        $words = self::words('categories', $locale)[$id] ?? [];

        return [
            'title' => $words['title'] ?? ('Category '.$id),
            'questions' => $words['questions'] ?? [],
            'feedback' => $words['feedback'] ?? [],
        ];
    }

    private static function tierWords(array $tier, ?string $locale): array
    {
        $words = self::words('tiers', $locale)[$tier['id']] ?? [];

        return [
            'id' => $tier['id'],
            'minPct' => $tier['minPct'],
            'maxPct' => $tier['maxPct'],
            'gaugeColor' => $tier['gaugeColor'],
            'name' => $words['name'] ?? $tier['id'],
            'summary' => $words['summary'] ?? '',
            'focus' => $words['focus'] ?? '',
            'cta' => $words['cta'] ?? '',
        ];
    }

    private static function words(string $key, ?string $locale): array
    {
        $words = trans('quiz_assessment.'.$key, [], $locale ?? app()->getLocale());

        return is_array($words) ? $words : [];
    }
}
