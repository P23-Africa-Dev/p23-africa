@if (!empty($details))
<section class="mt-4">
    <h3>Business and project details</h3>
    <dl>
        @foreach (['company_website' => 'Company website or LinkedIn', 'selected_goals' => 'Business goals', 'budget_choice' => 'Budget readiness', 'budget_currency' => 'Budget currency', 'assessment_outcome' => 'Recommended next step', 'role' => 'Role in the company', 'industry' => 'Industry', 'business_description' => 'Business overview', 'expansion_markets' => 'Expansion markets', 'referral_source' => 'How they heard about us', 'referral_other' => 'Referral details', 'start_timeline' => 'Start timeline', 'additional_notes' => 'Additional notes'] as $key => $label)
            @if (!empty($details[$key]))
                <dt>{{ $label }}</dt>
                <dd>{{ $key === 'assessment_outcome' ? \App\Models\ContactSubmission::routeLabel($details[$key]) : (is_array($details[$key]) ? implode(', ', $details[$key]) : $details[$key]) }}</dd>
            @endif
        @endforeach
        @if (!empty($details['preferred_slot']))
        <dt>Consultation time requested</dt>
        <dd>{{ $details['preferred_slot']['session_date'] }} at {{ $details['preferred_slot']['session_time'] }} ({{ $details['preferred_slot']['timezone'] }})</dd>
        @endif
        @if (!empty($details['discovery_request']))
        <dt>Discovery call request (awaiting confirmation)</dt>
        <dd>{{ $details['discovery_request']['preferred_date'] }} at {{ $details['discovery_request']['preferred_time'] }} ({{ $details['discovery_request']['timezone'] }})</dd>
        @endif
    </dl>
</section>
@endif
