<?php

namespace App\Services\Contact;

use App\Models\QuizSubmission;
use Illuminate\Support\Str;

/**
 * Turns a finished Readiness Assessment into contact-enquiry fields, so a quiz taker
 * who books a call never has to fill in the contact form again.
 */
class QuizContactMapper
{
    public const SOURCE = 'readiness_assessment';

    public const SERVICE = 'Market Entry & Expansion';

    /** Attributes for ContactSubmission::create(). */
    public function attributes(QuizSubmission $quiz, ?string $ip, ?string $userAgent): array
    {
        [$countryCode, $phone] = $this->splitPhone($quiz->phone);
        $markets = array_values(array_filter((array) ($quiz->target_markets ?? []), 'is_string'));

        return [
            'name' => strip_tags((string) $quiz->full_name),
            'company_name' => strip_tags((string) $quiz->company_name),
            'email' => filter_var((string) $quiz->email, FILTER_SANITIZE_EMAIL),
            'phone' => $phone,
            'country_code' => $countryCode,
            'services' => [self::SERVICE],
            'message' => $this->message($quiz, $markets),
            // No budget: quiz takers are booking a discovery call, as the contact form does for "not sure yet".
            'budget_range' => null,
            'locale' => in_array($quiz->locale, ['en', 'fr', 'de', 'nl'], true) ? $quiz->locale : 'en',
            'ip_address' => $ip,
            'user_agent' => $userAgent ? Str::limit($userAgent, 1000, '') : null,
            'status' => 'submitted',
            'submitted_at' => now(),
            'project_details' => [
                'role' => $quiz->role,
                'industry' => $quiz->industry ?: 'Not specified',
                'company_website' => $quiz->website,
                'business_description' => null,
                'expansion_markets' => $markets,
                'referral_source' => 'Readiness Assessment',
                'referral_other' => null,
                'start_timeline' => null,
                'additional_notes' => $quiz->expansion_plans ? strip_tags($quiz->expansion_plans) : null,
                'budget_currency' => config('contact.budget_currency', 'GBP'),
                'budget_unspecified' => true,
                'assessment_outcome' => 'discovery',
                'source' => self::SOURCE,
                'quiz_submission_id' => $quiz->id,
                'readiness' => [
                    'score' => $quiz->total_score,
                    'max_score' => $quiz->max_score,
                    'percentage' => $quiz->percentage,
                    'tier' => $quiz->tier_name,
                    'biggest_risk' => $quiz->biggest_risk_category,
                ],
            ],
        ];
    }

    /** A short English summary for the team, in the enquiry's message field. */
    private function message(QuizSubmission $quiz, array $markets): string
    {
        $lines = [
            sprintf(
                'Booked a call from the African Market Entry Readiness Assessment: %d%% (%d/%d), %s.',
                (int) $quiz->percentage,
                (int) $quiz->total_score,
                (int) $quiz->max_score,
                (string) $quiz->tier_name
            ),
            'Biggest immediate risk: '.($quiz->biggest_risk_category ?: 'none (no priority gaps)').'.',
        ];
        if ($markets !== []) {
            $lines[] = 'Target markets: '.implode(', ', $markets).'.';
        }
        if ($quiz->expansion_plans) {
            $lines[] = '';
            $lines[] = 'Expansion plans: '.strip_tags($quiz->expansion_plans);
        }

        return Str::limit(implode("\n", $lines), 2000, '');
    }

    /**
     * "+44 7700 900077" becomes ["+44", "7700 900077"], matching how the contact form stores phones.
     * A number without a known dial code is kept as typed; no phone stays empty.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function splitPhone(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [null, null];
        }

        $compact = preg_replace('/[^0-9+]/', '', $raw);
        if (str_starts_with($compact, '00')) {
            $compact = '+'.substr($compact, 2);
        }

        if (str_starts_with($compact, '+')) {
            $codes = collect($this->countries())->pluck('code')->filter()->unique()
                ->sortByDesc(fn ($code) => strlen($code))->values();
            foreach ($codes as $code) {
                if (str_starts_with($compact, $code)) {
                    $national = substr($compact, strlen($code));

                    return [$code, Str::limit($national, 20, '') ?: null];
                }
            }
        }

        return [null, Str::limit(preg_replace('/[^0-9 ()+\-]/', '', $raw), 20, '') ?: null];
    }

    private function countries(): array
    {
        static $countries = null;
        if ($countries === null) {
            $path = resource_path('data/contact-countries.json');
            $countries = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        }

        return $countries;
    }
}
