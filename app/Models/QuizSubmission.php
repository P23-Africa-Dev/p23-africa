<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizSubmission extends Model
{
    protected $fillable = [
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
}
