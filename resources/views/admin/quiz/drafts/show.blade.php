<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="font-semibold text-xl text-dark dark:text-gray-200 leading-tight dark-transition mb-1">
                    {{ __('Incomplete Assessment') }}
                </h2>
                <p class="text-muted dark:text-gray-400 text-sm mb-0">{{ $draft->full_name ?: 'No name given' }}@if ($draft->company_name) from {{ $draft->company_name }}@endif</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ orgRoute('admin.quiz.drafts.index') }}" class="btn btn-outline-secondary dark:border-gray-600 dark:text-gray-300">
                    <i class="fa fa-arrow-left me-2"></i>Back to list
                </a>
                @if (auth()->user()->hasRole('admin'))
                    <form method="POST" action="{{ orgRoute('admin.quiz.drafts.destroy', $draft->id) }}" onsubmit="return confirm('Delete this incomplete assessment? This cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger"><i class="fa fa-trash me-2"></i>Delete</button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    @php
        $profile = $draft->profile();
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition mb-3">
                        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 text-dark dark:text-gray-100">Step 1: Business profile</h6>
                            <span class="badge bg-success">Saved</span>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0">
                                @foreach (\App\Models\QuizDraft::PROFILE_FIELDS as $field => $label)
                                    @php
                                        $value = $profile[$field] ?? null;
                                        if (is_array($value)) {
                                            $value = implode(', ', $value);
                                        }
                                    @endphp
                                    @continue($value === null || $value === '')
                                    <dt class="col-sm-4 text-muted dark:text-gray-400 fw-normal">{{ $label }}</dt>
                                    <dd class="col-sm-8 text-dark dark:text-gray-100" style="white-space:pre-line">{{ $value }}</dd>
                                @endforeach
                            </dl>
                        </div>
                    </div>

                    @include('admin.quiz._answers', ['categories' => $draft->answersByCategory()])
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition mb-4" id="draft-status">
                        <div class="card-header bg-transparent">
                            <h6 class="mb-0 text-dark dark:text-gray-100">Status</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-2"><strong class="dark:text-gray-100">{{ $draft->stageLabel() }}</strong></p>
                            <p class="mb-2 small text-muted dark:text-gray-400">{{ $draft->answeredCount() }} of 14 questions answered</p>
                            <p class="mb-3"><span class="badge bg-{{ $draft->isSubmitted() ? 'primary' : ($draft->followed_up_at ? 'success' : 'warning') }}">{{ $draft->statusLabel() }}</span></p>

                            @if ($draft->isSubmitted() && $draft->quiz_submission_id)
                                <a href="{{ orgRoute('admin.quiz.show', $draft->quiz_submission_id) }}" class="btn btn-sm btn-outline-primary mb-3">
                                    <i class="fa fa-clipboard-check me-1"></i>Open the finished assessment (#{{ $draft->quiz_submission_id }})
                                </a>
                            @endif

                            @if (!$draft->isSubmitted())
                                <form method="POST" action="{{ orgRoute('admin.quiz.drafts.follow-up', $draft->id) }}">
                                    @csrf
                                    <input type="hidden" name="done" value="{{ $draft->followed_up_at ? 0 : 1 }}">
                                    <button type="submit" class="btn btn-sm {{ $draft->followed_up_at ? 'btn-outline-secondary' : 'btn-success' }}">
                                        <i class="fa {{ $draft->followed_up_at ? 'fa-undo' : 'fa-check' }} me-1"></i>{{ $draft->followed_up_at ? 'Mark as not followed up' : 'Mark as followed up' }}
                                    </button>
                                </form>
                                @if ($draft->followed_up_at)
                                    <p class="small text-muted dark:text-gray-400 mt-2 mb-0">
                                        Followed up {{ $draft->followed_up_at->format('j M Y, H:i') }}@if ($draft->followedUpBy) by {{ $draft->followedUpBy->name }}@endif
                                    </p>
                                @endif
                            @endif
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition mb-4">
                        <div class="card-header bg-transparent">
                            <h6 class="mb-0 text-dark dark:text-gray-100">Contact</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-1 dark:text-gray-100">@if ($draft->email)<a href="mailto:{{ $draft->email }}">{{ $draft->email }}</a>@else No email given @endif</p>
                            <p class="mb-0 dark:text-gray-100">{{ $draft->phone ?: 'No phone given' }}</p>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition">
                        <div class="card-header bg-transparent">
                            <h6 class="mb-0 text-dark dark:text-gray-100">Timeline</h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled mb-0 small dark:text-gray-200">
                                @foreach ([
                                    'Started (finished the business profile)' => $draft->created_at,
                                    'Clicked View Results' => $draft->submit_attempted_at,
                                    'Finished the assessment' => $draft->submitted_at,
                                    'Last active' => $draft->last_activity_at,
                                ] as $label => $at)
                                    <li class="d-flex justify-content-between py-1 border-bottom">
                                        <span class="text-muted dark:text-gray-400">{{ $label }}</span>
                                        <span>{{ $at ? $at->format('j M Y, H:i') : 'Not yet' }}</span>
                                    </li>
                                @endforeach
                                <li class="d-flex justify-content-between py-1">
                                    <span class="text-muted dark:text-gray-400">Language</span>
                                    <span>{{ strtoupper((string) $draft->locale) }}</span>
                                </li>
                            </ul>
                            @if ($draft->submit_failed && !$draft->isSubmitted())
                                <p class="small text-danger mt-2 mb-0"><i class="fa fa-exclamation-triangle me-1"></i>Their View Results did not go through, so they never saw their scorecard. Worth a call.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
