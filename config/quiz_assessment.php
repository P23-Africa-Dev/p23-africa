<?php

/*
|--------------------------------------------------------------------------
| African Market Entry Readiness Assessment
|--------------------------------------------------------------------------
|
| The structure and scoring rules of the quiz. Every word a visitor reads
| (questions, feedback, tiers, buttons) lives in lang/{locale}/quiz_assessment.php
| so the quiz is shown in the visitor's language. App\Support\QuizAssessment
| is the only place that scores answers; the page and the emails use its result.
|
*/

return [

    // Who receives the "new assessment" lead email. Production: contact@p23africa.com.
    'notify_email' => env('QUIZ_NOTIFY_EMAIL', 'contact@p23africa.com'),

    // Result emails sent to one address per hour (stops the form being used to spam someone).
    'result_emails_per_hour' => 3,

    // Answer values a question accepts (0 = not started ... 3 = complete).
    'answer_values' => [0, 1, 2, 3],

    // A category's band by its score out of 6: up to 'red' is red, up to 'amber' is amber, above is green.
    'bands' => [
        'red' => 2,
        'amber' => 4,
    ],

    // Stored values. Their display names are translated in lang/{locale}/quiz_assessment.php ('markets').
    'markets' => [
        'Nigeria',
        'Kenya',
        'South Africa',
        'Egypt',
        'Ghana',
        'Morocco',
        'Ethiopia',
        'Tanzania',
        'Rwanda',
        'Ivory Coast',
        'Senegal',
        'Uganda',
        'Multiple / Regional',
        'Undecided',
    ],

    // isOptionalNA: the visitor may mark the whole category "not applicable" (it is then left out of the score).
    'categories' => [
        ['id' => 1, 'isOptionalNA' => false, 'questions' => ['q1_1', 'q1_2']],
        ['id' => 2, 'isOptionalNA' => false, 'questions' => ['q2_1', 'q2_2']],
        ['id' => 3, 'isOptionalNA' => false, 'questions' => ['q3_1', 'q3_2']],
        ['id' => 4, 'isOptionalNA' => false, 'questions' => ['q4_1', 'q4_2']],
        ['id' => 5, 'isOptionalNA' => true, 'questions' => ['q5_1', 'q5_2']],
        ['id' => 6, 'isOptionalNA' => false, 'questions' => ['q6_1', 'q6_2']],
        ['id' => 7, 'isOptionalNA' => false, 'questions' => ['q7_1', 'q7_2']],
    ],

    // Overall readiness tiers by percentage (rounded to a whole number). They must cover 0 to 100 without gaps.
    'tiers' => [
        ['id' => 'tier1', 'minPct' => 0, 'maxPct' => 33, 'gaugeColor' => '#DC2626'],
        ['id' => 'tier2', 'minPct' => 34, 'maxPct' => 60, 'gaugeColor' => '#D97706'],
        ['id' => 'tier3', 'minPct' => 61, 'maxPct' => 81, 'gaugeColor' => '#2563EB'],
        ['id' => 'tier4', 'minPct' => 82, 'maxPct' => 100, 'gaugeColor' => '#059669'],
    ],
];
