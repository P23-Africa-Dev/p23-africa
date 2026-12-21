<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="font-semibold text-xl text-dark dark:text-gray-200 leading-tight dark-transition mb-1">
                    {{ __('Readiness Assessment') }} #{{ $submission->id }}
                </h2>
                <p class="text-muted dark:text-gray-400 text-sm mb-0">{{ $submission->full_name }} from {{ $submission->company_name }}</p>
            </div>
            <a href="{{ orgRoute('admin.quiz.index') }}" class="btn btn-outline-secondary dark:border-gray-600 dark:text-gray-300">
                <i class="fa fa-arrow-left me-2"></i>Back to list
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition mb-4" id="quiz-result">
                        <div class="card-body d-flex flex-wrap gap-4 align-items-center">
                            <div>
                                <div class="small text-muted dark:text-gray-400">Readiness score</div>
                                <div class="fs-3 fw-bold text-dark dark:text-gray-100">{{ $submission->percentage }}%</div>
                                <div class="small text-muted dark:text-gray-400">{{ $submission->total_score }} / {{ $submission->max_score }} pts</div>
                            </div>
                            <div>
                                <div class="small text-muted dark:text-gray-400">Tier</div>
                                <div class="fs-5 fw-semibold text-dark dark:text-gray-100">{{ $submission->tier_name }}</div>
                            </div>
                            <div>
                                <div class="small text-muted dark:text-gray-400">Biggest immediate risk</div>
                                <div class="fw-semibold text-dark dark:text-gray-100">{{ $submission->biggest_risk_category ?: 'No priority gaps' }}</div>
                            </div>
                        </div>
                    </div>

                    @include('admin.quiz._answers', ['categories' => $categories])
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition mb-4">
                        <div class="card-header bg-transparent">
                            <h6 class="mb-0 text-dark dark:text-gray-100">Lead profile</h6>
                        </div>
                        <div class="card-body">
                            <dl class="mb-0 small">
                                @foreach ([
                                    'Email' => $submission->email,
                                    'Phone' => $submission->phone,
                                    'Company' => $submission->company_name,
                                    'Website' => $submission->website,
                                    'Role' => $submission->role,
                                    'Industry' => $submission->industry,
                                    'Target markets' => implode(', ', $submission->target_markets ?? []),
                                    'Expansion plans' => $submission->expansion_plans,
                                    'Language' => strtoupper((string) $submission->locale),
                                    'Finished' => $submission->created_at?->format('j M Y, H:i'),
                                ] as $label => $value)
                                    <dt class="text-muted dark:text-gray-400 fw-normal">{{ $label }}</dt>
                                    <dd class="text-dark dark:text-gray-100" style="white-space:pre-line">
                                        @if ($label === 'Email' && $value)
                                            <a href="mailto:{{ $value }}">{{ $value }}</a>
                                        @elseif ($label === 'Website' && $value && preg_match('#^https?://#i', $value))
                                            <a href="{{ $value }}" target="_blank" rel="noopener noreferrer nofollow">{{ $value }}</a>
                                        @else
                                            {{ $value ?: 'Not given' }}
                                        @endif
                                    </dd>
                                @endforeach
                            </dl>
                        </div>
                    </div>

                    @if ($submission->contact_submission_id)
                        @php
                            $booked = $submission->bookedCall();
                        @endphp
                        <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition mb-4">
                            <div class="card-body small">
                                <div class="fw-semibold text-dark dark:text-gray-100 mb-1">
                                    <i class="bi bi-calendar-check me-1" aria-hidden="true"></i>
                                    {{ $booked ? 'Booked a call' : 'Started booking a call' }}
                                </div>
                                @if ($booked)
                                    <div class="text-dark dark:text-gray-100">
                                        {{ $booked['preferred_date'] ?? '' }} at {{ $booked['preferred_time'] ?? '' }}
                                        {{ ($booked['timezone'] ?? '') === 'Africa/Lagos' ? 'WAT' : ($booked['timezone'] ?? '') }}
                                        <span class="text-muted">({{ ($booked['status'] ?? '') === 'scheduled' ? 'on the calendar' : 'needs a calendar invite by hand' }})</span>
                                    </div>
                                @endif
                                <a href="{{ orgRoute('admin.contact.show', $submission->contact_submission_id) }}">Open the enquiry #{{ $submission->contact_submission_id }}</a>
                            </div>
                        </div>
                    @endif

                    @if ($submission->draft)
                        <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition">
                            <div class="card-body small">
                                Started {{ $submission->draft->created_at?->format('j M Y, H:i') }}.
                                <a href="{{ orgRoute('admin.quiz.drafts.show', $submission->draft->id) }}">See their step-by-step progress</a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
