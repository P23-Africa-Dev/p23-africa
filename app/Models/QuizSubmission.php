<?php

namespace App\Models;

use App\Models\Concerns\RecordsVisitorIds;
use Illuminate\Database\Eloquent\Model;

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
    ];

    protected $casts = [
        'target_markets' => 'array',
        'answers' => 'array',
        'category_scores' => 'array',
        'cat5_na' => 'boolean',
        'total_score' => 'integer',
        'max_score' => 'integer',
        'percentage' => 'integer',
    ];

    public function draft()
    {
        return $this->hasOne(QuizDraft::class, 'quiz_submission_id');
    }
}
