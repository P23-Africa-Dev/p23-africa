<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('quiz_assessment.email.heading') }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.6; max-width: 640px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #0a3d43;">{{ __('quiz_assessment.email.heading') }}</h2>
    <p>{{ __('quiz_assessment.email.hello', ['name' => $data['full_name'] ?? '']) }}</p>
    <p>{{ __('quiz_assessment.email.thanks', ['company' => $data['company_name'] ?? __('quiz_assessment.email.your_business')]) }}</p>

    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin: 18px 0;">
        <p style="margin: 0 0 6px;"><strong>{{ __('quiz_assessment.email.score') }}:</strong> {{ $data['total_score'] ?? 0 }} / {{ $data['max_score'] ?? 42 }} ({{ $data['percentage'] ?? 0 }}%)</p>
        <p style="margin: 0 0 6px;"><strong>{{ __('quiz_assessment.email.tier') }}:</strong> {{ $data['tier']['name'] ?? '' }}</p>
        @if (!empty($data['priority_gap']) && !empty($data['lowest_category']))
            <p style="margin: 0;"><strong>{{ __('quiz_assessment.email.risk') }}:</strong> {{ $data['lowest_category']['title'] }} ({{ $data['lowest_category']['score'] }}/6)</p>
        @else
            <p style="margin: 0;"><strong>{{ __('quiz_assessment.email.no_gap') }}</strong></p>
        @endif
    </div>

    @if (!empty($data['tier']['summary']))
        <p>{{ $data['tier']['summary'] }}</p>
    @endif

    @if (!empty($data['tier']['focus']))
        <h4 style="color: #0a3d43; margin-bottom: 6px;">{{ __('quiz_assessment.email.priority_focus') }}</h4>
        <p style="margin-top: 0;">{{ $data['tier']['focus'] }}</p>
    @endif

    @if (!empty($data['category_scores']))
        <h4 style="color: #0a3d43; margin-bottom: 8px;">{{ __('quiz_assessment.email.breakdown') }}</h4>
        <ul>
            @foreach ($data['category_scores'] as $cat)
                <li style="margin-bottom: 8px;">
                    <strong>{{ $cat['id'] }}. {{ $cat['title'] }}:</strong>
                    {{ $cat['score'] === null ? __('quiz_assessment.ui.na_short') : $cat['score'] . ' / 6' }}
                    @if (!empty($cat['nextStep']))
                        <br><span style="color: #475569;">{{ __('quiz_assessment.email.next_step') }}: {{ $cat['nextStep'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <p style="margin-top: 24px;">
        <a href="{{ $data['contact_url'] ?? url('/contact') }}" style="display: inline-block; background: #591044; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: bold;">
            {{ $data['tier']['cta'] ?? '' }}
        </a>
    </p>

    <p style="margin-top: 24px; font-size: 13px; color: #64748b;">
        {{ __('quiz_assessment.email.footer') }}
    </p>
</body>
</html>
