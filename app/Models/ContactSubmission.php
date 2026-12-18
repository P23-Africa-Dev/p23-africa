<?php

namespace App\Models;

use App\Models\Concerns\RecordsVisitorIds;
use Illuminate\Database\Eloquent\Model;

class ContactSubmission extends Model
{
    use RecordsVisitorIds;

    protected $fillable = [
        'name',
        'company_name',
        'email',
        'phone',
        'country_code',
        'services',
        'message',
        'budget_range',
        'project_details',
        'ip_address',
        'user_agent',
        'email_sent_at',
        'status',
        'session_id',
        'keystroke_count',
        'last_activity_at',
        'field_interactions',
        'draft_created_at',
        'submitted_at',
        'locale',
    ];

    protected $casts = [
        'services' => 'array',
        'project_details' => 'array',
        'field_interactions' => 'array',
        'email_sent_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'draft_created_at' => 'datetime',
        'submitted_at' => 'datetime'
    ];

    /**
     * Scope for draft submissions
     */
    public function scopeDrafts($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope for submitted forms
     */
    public function scopeSubmitted($query)
    {
        return $query->where('status', 'submitted');
    }

    /**
     * Check if submission is a draft
     */
    public function isDraft()
    {
        return $this->status === 'draft';
    }

    /**
     * Check if submission was completed
     */
    public function isSubmitted()
    {
        return $this->status === 'submitted';
    }

    /**
     * Whether this enquiry came from the multi-step contact form (contact-v2).
     */
    public function isSteppedEnquiry(): bool
    {
        $details = is_array($this->project_details) ? $this->project_details : [];

        return isset($details['assessment_outcome']) || isset($details['budget_currency']);
    }

    /**
     * Human budget: "£2,000", "Not sure" (stepped form left blank), or null for legacy rows without a budget.
     */
    public function budgetLabel(): ?string
    {
        return self::formatBudget($this->budget_range, $this->project_details);
    }

    /**
     * Same as budgetLabel() for plain arrays (e.g. mail data from toArray()).
     */
    public static function formatBudget(mixed $amount, mixed $projectDetails): ?string
    {
        $details = is_array($projectDetails) ? $projectDetails : (is_string($projectDetails) ? (json_decode($projectDetails, true) ?: []) : []);
        $stepped = isset($details['assessment_outcome']) || isset($details['budget_currency']);

        if ($amount === null || $amount === '') {
            return $stepped ? 'Not sure' : null;
        }

        // Older (pre multi-step) enquiries were captured in US dollars; the multi-step form uses GBP.
        $currency = $details['budget_currency'] ?? ($stepped ? 'GBP' : 'USD');
        $symbol = ['GBP' => '£', 'USD' => '$', 'EUR' => '€', 'NGN' => '₦'][$currency] ?? ($currency . ' ');

        return $symbol . number_format((float) $amount);
    }

    /**
     * Where the multi-step form sent this enquiry: resources, consultation, discovery (null for legacy rows).
     */
    public function assessmentRoute(): ?string
    {
        $details = is_array($this->project_details) ? $this->project_details : [];
        $route = $details['assessment_outcome'] ?? null;

        return in_array($route, ['resources', 'consultation', 'discovery'], true) ? $route : null;
    }

    public function assessmentRouteLabel(): ?string
    {
        return self::routeLabel($this->assessmentRoute());
    }

    /**
     * Plain wording for an assessment route ("discovery" -> "Discovery call").
     */
    public static function routeLabel(?string $route): ?string
    {
        return match ($route) {
            'resources' => 'Resource Hub',
            'consultation' => 'Paid consultation',
            'discovery' => 'Discovery call',
            default => $route ?: null,
        };
    }

    /**
     * Phone number with its dialling code, e.g. "+44 7911 123456".
     */
    public static function formatPhone(?string $countryCode, ?string $phone): ?string
    {
        $phone = trim((string) $phone);
        $countryCode = trim((string) $countryCode);
        if ($phone === '') {
            return null;
        }
        if ($countryCode === '' || str_starts_with($phone, '+')) {
            return $phone;
        }

        return $countryCode . ' ' . $phone;
    }

    public function fullPhone(): ?string
    {
        return self::formatPhone($this->country_code, $this->phone);
    }

    public function consultationApplicationId(): ?int
    {
        $details = is_array($this->project_details) ? $this->project_details : [];
        $id = $details['consultation_application_id'] ?? null;

        return is_numeric($id) ? (int) $id : null;
    }

    public function consultationApplication(): ?ConsultationApplication
    {
        $id = $this->consultationApplicationId();
        if (!$id) {
            return null;
        }

        if (!array_key_exists('linked_consultation', $this->relations)) {
            $this->setRelation('linked_consultation', ConsultationApplication::find($id));
        }

        return $this->getRelation('linked_consultation');
    }

    /**
     * How far the visitor got after sending the form.
     *
     * @return array{label: string, tone: string}
     */
    public function assessmentStage(): array
    {
        $details = is_array($this->project_details) ? $this->project_details : [];

        switch ($this->assessmentRoute()) {
            case 'resources':
                return ['label' => 'Sent to Resource Hub', 'tone' => 'secondary'];
            case 'consultation':
                if ($application = $this->consultationApplication()) {
                    return ['label' => 'Consultation #' . $application->id . ' (' . $application->getStatusText() . ')', 'tone' => 'success'];
                }
                if (!empty($details['preferred_slot'])) {
                    return ['label' => "Picked a slot, didn't finish", 'tone' => 'warning'];
                }

                return ['label' => "Didn't schedule", 'tone' => 'danger'];
            case 'discovery':
                $status = $details['discovery_request']['status'] ?? null;
                if ($status === 'scheduled') {
                    return ['label' => 'Call booked', 'tone' => 'success'];
                }
                if ($status === 'requested') {
                    return ['label' => 'Call requested (book manually)', 'tone' => 'warning'];
                }

                return ['label' => "Didn't schedule", 'tone' => 'danger'];
            default:
                return ['label' => 'Not set', 'tone' => 'light'];
        }
    }

    /**
     * Get the completion percentage based on filled fields
     */
    public function getCompletionPercentage()
    {
        $requiredFields = ['name', 'company_name', 'email', 'phone', 'services', 'message'];
        $filledFields = 0;

        foreach ($requiredFields as $field) {
            if (!empty($this->$field)) {
                $filledFields++;
            }
        }

        return round(($filledFields / count($requiredFields)) * 100);
    }
}
