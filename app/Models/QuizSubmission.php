<?php

namespace App\Models;

use App\Models\Concerns\RecordsVisitorIds;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A finished African Market Entry Readiness Assessment. Mirrored to the
 * Marketing Engine (see App\Bridge\BridgeResources). Unfinished ones are QuizDraft.
 */
class QuizSubmission extends Model
{
    use RecordsVisitorIds;

    protected $fillable = [
        'draft_key',
        'full_name',
        'email',
        'phone',
        'company_name',
        'website',
        'role',
        'industry',
        'target_markets',
        'expansion_plans',
        'answers',
        'cat5_na',
        'total_score',
        'max_score',
        'percentage',
        'tier_id',
        'tier_name',
        'biggest_risk_category',
        'category_scores',
        'locale',
        'ip_address',
        'user_agent',
        'contact_submission_id',
    ];

    /** Never shown in JSON or arrays: it lets the holder book a call as this person. */
    protected $hidden = ['booking_token'];

    protected $casts = [
        'target_markets' => 'array',
        'answers' => 'array',
        'category_scores' => 'array',
        'cat5_na' => 'boolean',
        'total_score' => 'integer',
        'max_score' => 'integer',
        'percentage' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $submission) {
            if (! $submission->booking_token) {
                $submission->booking_token = Str::random(48);
            }
        });
    }

    public function draft()
    {
        return $this->hasOne(QuizDraft::class, 'quiz_submission_id');
    }

    /** The enquiry created when they booked a call from their scorecard. */
    public function contactSubmission()
    {
        return $this->belongsTo(ContactSubmission::class);
    }

    /** The scheduled call, once they booked one from their scorecard. */
    public function bookedCall(): ?array
    {
        $details = $this->contactSubmission?->project_details;
        $request = is_array($details) ? ($details['discovery_request'] ?? null) : null;

        return is_array($request) ? $request : null;
    }

    /** "Book a call" link that opens the pre-filled booking page in their language. */
    public function bookingUrl(): ?string
    {
        if (! $this->booking_token) {
            return null;
        }

        $locale = in_array($this->locale, ['fr', 'de', 'nl'], true) ? $this->locale : 'en';

        return $locale === 'en'
            ? route('quiz.book', ['token' => $this->booking_token])
            : route('locale.quiz.book', ['locale' => $locale, 'token' => $this->booking_token]);
    }
}
