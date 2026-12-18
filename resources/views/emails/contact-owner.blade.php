@extends('emails.layouts.team')

@php
    $details = is_array($data['project_details'] ?? null) ? $data['project_details'] : [];
    $notSaved = !empty($data['not_saved']);
    $isDiscoveryRequest = ($data['notification'] ?? null) === 'discovery_request';
    $name = trim((string) ($data['name'] ?? '')) ?: 'Someone';
    $company = trim((string) ($data['company_name'] ?? ''));
    $who = $company !== '' ? $name . ' from ' . $company : $name;
    $phone = \App\Models\ContactSubmission::formatPhone($data['country_code'] ?? null, $data['phone'] ?? null);
    $join = fn ($value) => is_array($value) ? implode(', ', array_filter(array_map('strval', $value))) : (string) ($value ?? '');
    $services = $data['services'] ?? ($data['selected_services'] ?? []);

    try {
        $submittedAt = !empty($data['created_at']) ? \Illuminate\Support\Carbon::parse($data['created_at']) : now();
    } catch (\Throwable $e) {
        $submittedAt = now();
    }
    $submittedLabel = $submittedAt->copy()->setTimezone(config('services.contact_digest.timezone', 'Europe/London'))->format('D j M Y, H:i') . ' (London)';

    $referral = $details['referral_source'] ?? null;
    if ($referral === 'Other' && !empty($details['referral_other'])) {
        $referral = 'Other (' . $details['referral_other'] . ')';
    }

    $slot = $details['preferred_slot'] ?? null;
    $discovery = $details['discovery_request'] ?? null;

    $rows = [
        ['Name', $name === 'Someone' ? null : $name],
        ['Company', $company],
        ['Email', $data['email'] ?? null, !empty($data['email']) ? 'mailto:' . $data['email'] : null],
        ['Phone', $phone, $phone ? 'tel:' . preg_replace('/[^0-9+]/', '', $phone) : null],
        ['Role', $details['role'] ?? null],
        ['Industry', $details['industry'] ?? null],
        ['Website / LinkedIn', $details['company_website'] ?? null],
        ['Services', $join($services)],
        ['Expansion markets', $join($details['expansion_markets'] ?? null)],
        ['Budget', \App\Models\ContactSubmission::formatBudget($data['budget_range'] ?? null, $details)],
        ['Start timeline', $details['start_timeline'] ?? null],
        ['Recommended next step', \App\Models\ContactSubmission::routeLabel($details['assessment_outcome'] ?? null)],
        ['Consultation time requested', $slot ? trim(($slot['session_date'] ?? '') . ' at ' . ($slot['session_time'] ?? '') . ' (' . ($slot['timezone'] ?? '') . ')') : null],
        ['Discovery call requested', $discovery ? trim(($discovery['preferred_date'] ?? '') . ' at ' . ($discovery['preferred_time'] ?? '') . ' (' . ($discovery['timezone'] ?? '') . ')') : null],
        ['How they heard about us', $referral],
        ['Submitted', $submittedLabel],
        ['Enquiry ID', !empty($data['id']) ? '#' . $data['id'] : null],
    ];

    $preheader = $notSaved
        ? 'NOT SAVED: please follow up with ' . $who . ' by hand'
        : ($isDiscoveryRequest ? $who . ' picked a discovery call time' : 'New enquiry from ' . $who);
    $intro = match (true) {
        $notSaved => $who . ' sent an enquiry through the website, but it could not be saved, so it is not in the admin dashboard. Everything they entered is below.',
        $isDiscoveryRequest => $who . ' picked a time for a discovery call. Please confirm it with them.',
        default => $who . ' sent an enquiry through the website contact form.',
    };

    if (!empty($data['id'])) {
        $buttonUrl = route('admin.contact.show', $data['id']);
        $buttonLabel = 'Open in admin dashboard';
    } elseif (!empty($data['email'])) {
        $buttonUrl = 'mailto:' . $data['email'];
        $buttonLabel = 'Reply to ' . $name;
    }
    $footerNote = !empty($data['ip_address']) ? 'Sent from IP address ' . $data['ip_address'] . '.' : null;
@endphp

@if ($notSaved)
    @section('alert')
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 24px;">
            <tr>
                <td style="background:#fff1f4;border:1px solid #f1b8c8;border-left:5px solid #b3173f;border-radius:10px;padding:14px 16px;font-size:14px;line-height:21px;color:#7d1230;">
                    <strong style="font-size:15px;">&#9888; NOT SAVED TO THE DATABASE</strong><br>
                    This enquiry is not in the admin dashboard. Please follow up with this person by hand, and check the website for errors.
                </td>
            </tr>
        </table>
    @endsection
@endif

@section('content')
    @include('emails.partials.team-rows', ['rows' => $rows])

    @if (!empty($data['message']))
        <p style="margin:24px 0 8px;font-size:15px;font-weight:bold;color:#10181b;">What they're looking for:</p>
        <p style="margin:0;padding:14px 16px;background:#f6f8f9;border-left:4px solid #df77c5;border-radius:6px;font-size:15px;line-height:22px;color:#1f2a2e;white-space:pre-line;">"{{ $data['message'] }}"</p>
    @endif

    @if (!empty($details['additional_notes']))
        <p style="margin:20px 0 8px;font-size:15px;font-weight:bold;color:#10181b;">Anything else they told us:</p>
        <p style="margin:0;padding:14px 16px;background:#f6f8f9;border-left:4px solid #0e3b43;border-radius:6px;font-size:15px;line-height:22px;color:#1f2a2e;white-space:pre-line;">"{{ $details['additional_notes'] }}"</p>
    @endif
@endsection
