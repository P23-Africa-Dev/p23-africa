<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Your African Market Entry Readiness Result</title>
</head>
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.6; max-width: 640px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #0a3d43;">Your African Market Entry Readiness Scorecard</h2>
    <p>Hello {{ $data['full_name'] ?? $data['name'] ?? 'there' }},</p>
    <p>Thank you for completing P23 Africa’s African Market Entry Readiness Assessment for <strong>{{ $data['company_name'] ?? 'your business' }}</strong>.</p>

    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin: 18px 0;">
        <p style="margin: 0 0 6px;"><strong>Readiness Score:</strong> {{ $data['total_score'] ?? 0 }} / {{ $data['max_score'] ?? 42 }} ({{ $data['percentage'] ?? 0 }}%)</p>
        <p style="margin: 0 0 6px;"><strong>Readiness Tier:</strong> {{ $data['tier_name'] ?? $data['label'] ?? '' }}</p>
        @if (!empty($data['biggest_risk_category']))
            <p style="margin: 0;"><strong>Single Biggest Immediate Risk:</strong> {{ $data['biggest_risk_category'] }}</p>
        @endif
    </div>

    @if (!empty($data['tier']['summary']))
        <p>{{ $data['tier']['summary'] }}</p>
    @endif

    @if (!empty($data['tier']['focus']))
        <h4 style="color: #0a3d43; margin-bottom: 6px;">Priority Focus</h4>
        <p style="margin-top: 0;">{{ $data['tier']['focus'] }}</p>
    @endif

    @if (!empty($data['category_scores']))
        <h4 style="color: #0a3d43; margin-bottom: 8px;">Readiness Breakdown by Category</h4>
        <ul>
            @foreach ($data['category_scores'] as $cat)
                <li style="margin-bottom: 8px;">
                    <strong>{{ $cat['id'] }}. {{ $cat['title'] }}:</strong>
                    {{ $cat['score'] === null ? 'N/A' : $cat['score'] . ' / 6' }}
                    @if (!empty($cat['nextStep']))
                        <br><span style="color: #475569;">Next step: {{ $cat['nextStep'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <p style="margin-top: 24px;">
        <a href="{{ route('contact') }}" style="display: inline-block; background: #591044; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: bold;">
            {{ $data['tier']['cta'] ?? 'Book a Consultation with P23 Africa' }}
        </a>
    </p>

    <p style="margin-top: 24px; font-size: 13px; color: #64748b;">
        P23 Africa | Helping Global Businesses Enter &amp; Grow Across Africa
    </p>
</body>
</html>
