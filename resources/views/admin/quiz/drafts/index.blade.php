<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="font-semibold text-xl text-dark dark:text-gray-200 leading-tight dark-transition mb-1">
                    {{ __('Incomplete Assessments') }}
                </h2>
                <p class="text-muted dark:text-gray-400 text-sm mb-0">People who filled in the business profile of the readiness assessment but never finished it</p>
            </div>
            <a href="{{ orgRoute('admin.quiz.index') }}" class="btn btn-outline-secondary dark:border-gray-600 dark:text-gray-300">
                <i class="fa fa-clipboard-check me-2"></i>Finished assessments
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="row g-3 mb-4">
                @foreach ([
                    ['Incomplete, last 7 days', $stats['incomplete_7'], 'fa-hourglass-half', 'text-warning'],
                    ['Not followed up yet', $stats['open'], 'fa-user-clock', 'text-danger'],
                    ['Followed up', $stats['followed_up'], 'fa-check', 'text-success'],
                    ['Finished later', $stats['submitted'], 'fa-clipboard-check', 'text-primary'],
                ] as [$label, $count, $icon, $tone])
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm h-100 dark:bg-gray-800 dark-transition">
                            <div class="card-body">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="fa {{ $icon }} {{ $tone }}"></i>
                                    <small class="text-muted dark:text-gray-400">{{ $label }}</small>
                                </div>
                                <div class="fs-4 fw-bold text-dark dark:text-gray-100">{{ $count }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ orgRoute('admin.quiz.drafts.index') }}" class="row g-2 align-items-end" id="quizDraftFilters">
                        <div class="col-md-3">
                            <label class="form-label small text-muted dark:text-gray-400 mb-1" for="draftSearch">Search</label>
                            <input type="text" id="draftSearch" name="search" value="{{ request('search') }}" class="form-control dark:bg-gray-700 dark:text-gray-100" placeholder="Name, email, company, phone">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted dark:text-gray-400 mb-1" for="draftStatus">Status</label>
                            <select id="draftStatus" name="status" class="form-select dark:bg-gray-700 dark:text-gray-100">
                                @foreach (['incomplete' => 'Not followed up yet', 'followed_up' => 'Followed up', 'submitted' => 'Finished later', 'all' => 'All'] as $value => $label)
                                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted dark:text-gray-400 mb-1" for="draftReached">How far they got</label>
                            <select id="draftReached" name="reached" class="form-select dark:bg-gray-700 dark:text-gray-100">
                                <option value="">Any</option>
                                <option value="profile" @selected(request('reached') === 'profile')>Stopped on category 1</option>
                                <option value="middle" @selected(request('reached') === 'middle')>Stopped on categories 2 to 6</option>
                                <option value="last" @selected(request('reached') === 'last')>Stopped on the last category</option>
                                <option value="send" @selected(request('reached') === 'send')>Clicked View Results</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted dark:text-gray-400 mb-1" for="draftFrom">Last active from</label>
                            <input type="date" id="draftFrom" name="date_from" value="{{ request('date_from') }}" class="form-control dark:bg-gray-700 dark:text-gray-100">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted dark:text-gray-400 mb-1" for="draftTo">to</label>
                            <input type="date" id="draftTo" name="date_to" value="{{ request('date_to') }}" class="form-control dark:bg-gray-700 dark:text-gray-100">
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-primary w-100" title="Filter" aria-label="Filter"><i class="fa fa-search"></i></button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="dark:text-gray-100">Name</th>
                                    <th class="dark:text-gray-100">Company</th>
                                    <th class="dark:text-gray-100">Email</th>
                                    <th class="dark:text-gray-100">Phone</th>
                                    <th class="dark:text-gray-100">How far they got</th>
                                    <th class="dark:text-gray-100">Answered</th>
                                    <th class="dark:text-gray-100">Last active</th>
                                    <th class="dark:text-gray-100">Status</th>
                                    <th class="dark:text-gray-100"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($drafts as $draft)
                                    @php
                                        $stageTone = $draft->isSubmitted() ? 'success' : ($draft->submit_attempted_at ? 'danger' : ($draft->reached_step >= 6 ? 'warning' : 'secondary'));
                                        $statusTone = $draft->isSubmitted() ? 'primary' : ($draft->followed_up_at ? 'success' : 'warning');
                                    @endphp
                                    <tr>
                                        <td class="dark:text-gray-100"><a href="{{ orgRoute('admin.quiz.drafts.show', $draft->id) }}" class="fw-semibold text-decoration-none">{{ $draft->full_name ?: 'No name given' }}</a></td>
                                        <td class="dark:text-gray-100">{{ $draft->company_name ?: 'Not given' }}</td>
                                        <td class="dark:text-gray-100">{{ $draft->email ?: 'Not given' }}</td>
                                        <td class="dark:text-gray-100 text-nowrap">{{ $draft->phone ?: 'Not given' }}</td>
                                        <td><span class="badge bg-{{ $stageTone }}">{{ $draft->stageLabel() }}</span></td>
                                        <td class="dark:text-gray-100 text-nowrap">{{ $draft->answeredCount() }} / 14</td>
                                        <td class="dark:text-gray-100 text-nowrap" title="{{ $draft->last_activity_at }}">{{ $draft->last_activity_at?->diffForHumans() ?? 'Not yet' }}</td>
                                        <td><span class="badge bg-{{ $statusTone }}">{{ $draft->statusLabel() }}</span></td>
                                        <td class="text-end"><a href="{{ orgRoute('admin.quiz.drafts.show', $draft->id) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted dark:text-gray-400 py-5">
                                            No incomplete assessments match these filters.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="mt-3">{{ $drafts->links() }}</div>
        </div>
    </div>
</x-app-layout>
