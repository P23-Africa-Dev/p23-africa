@if ($contact->assessmentRoute())
    @php $stage = $contact->assessmentStage(); @endphp
    <div class="small fw-medium">{{ $contact->assessmentRouteLabel() }}</div>
    @if ($application = $contact->consultationApplication())
        <a href="{{ orgRoute('admin.consultation.show', $application->id) }}"
            class="badge bg-{{ $stage['tone'] }} text-decoration-none">{{ $stage['label'] }}</a>
    @else
        <span class="badge bg-{{ $stage['tone'] }}{{ $stage['tone'] === 'warning' || $stage['tone'] === 'light' ? ' text-dark' : '' }}">{{ $stage['label'] }}</span>
    @endif
@else
    <span class="text-muted small">Earlier form</span>
@endif
