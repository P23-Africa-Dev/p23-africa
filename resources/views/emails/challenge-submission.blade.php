<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Market Entry Readiness Submission</title>
</head>
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.5;">
    <h2 style="color: #0a3d43;">New African Market Entry Readiness Assessment</h2>

    @if (!($data['saved'] ?? true))
        <p style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 14px; border-radius: 8px;">
            <strong>This assessment could not be saved to the website database.</strong> This email is the only copy, so please keep it.
        </p>
    @endif

    <p><strong>Overall Score:</strong> {{ $data['total_score'] ?? 0 }} / {{ $data['max_score'] ?? 42 }} ({{ $data['percentage'] ?? 0 }}%)</p>
    <p><strong>Readiness Tier:</strong> {{ $data['tier_name'] ?? 'N/A' }}</p>
    <p><strong>Biggest Immediate Risk:</strong> {{ $data['biggest_risk_category'] ?? 'No priority gaps (every category scored 5 or 6)' }}</p>
    <p><strong>Language:</strong> {{ strtoupper($data['locale'] ?? 'en') }}</p>

    @if (!empty($data['admin_url']))
        <p><a href="{{ $data['admin_url'] }}">Open this assessment in the admin dashboard (#{{ $data['submission_id'] }})</a></p>
    @endif

    <hr>
    <h3>Lead Profile</h3>
    <p><strong>Full Name:</strong> {{ $data['full_name'] ?? 'Not provided' }}</p>
    <p><strong>Work Email:</strong> <a href="mailto:{{ $data['email'] ?? '' }}">{{ $data['email'] ?? 'Not provided' }}</a></p>
    <p><strong>Phone:</strong> {{ ($data['phone'] ?? null) ?: 'Not provided' }}</p>
    <p><strong>Company:</strong> {{ $data['company_name'] ?? 'Not provided' }}</p>
    <p><strong>Website:</strong> {{ ($data['website'] ?? null) ?: 'Not provided' }}</p>
    <p><strong>Role:</strong> {{ ($data['role'] ?? null) ?: 'Not provided' }}</p>
    <p><strong>Industry:</strong> {{ ($data['industry'] ?? null) ?: 'Not provided' }}</p>
    <p><strong>Target African Markets:</strong> {{ !empty($data['target_markets']) ? implode(', ', $data['target_markets']) : 'Not specified' }}</p>
    <p><strong>Expansion Plans:</strong> {{ ($data['expansion_plans'] ?? null) ?: 'Not provided' }}</p>

    @if (!empty($data['category_scores']))
        <hr>
        <h3>Category Breakdown</h3>
        <ul>
            @foreach ($data['category_scores'] as $cat)
                <li>
                    <strong>{{ $cat['id'] }}. {{ $cat['title'] }}:</strong>
                    {{ $cat['score'] === null ? 'N/A (Direct entry)' : $cat['score'] . ' / 6' }}
                    - {{ $cat['headline'] ?? '' }}
                </li>
            @endforeach
        </ul>
    @endif
</body>
</html>
