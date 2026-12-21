<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="font-semibold text-xl text-dark dark:text-gray-200 leading-tight dark-transition mb-1">
                    {{ __('Readiness Assessments') }}
                </h2>
                <p class="text-muted dark:text-gray-400 text-sm mb-0">Finished African Market Entry Readiness Assessments from /quiz/start</p>
            </div>
            <a href="{{ orgRoute('admin.quiz.drafts.index') }}" class="btn btn-outline-secondary dark:border-gray-600 dark:text-gray-300">
                <i class="fa fa-hourglass-half me-2"></i>Incomplete assessments ({{ $stats['incomplete'] }})
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="row g-3 mb-4">
                @foreach ([
                    ['Finished, all time', $stats['total'], 'fa-clipboard-check', 'text-primary'],
                    ['Finished, last 7 days', $stats['last_7'], 'fa-calendar-week', 'text-success'],
                    ['Average readiness', $stats['average'] . '%', 'fa-tachometer-alt', 'text-warning'],
                    ['Incomplete, not followed up', $stats['incomplete'], 'fa-user-clock', 'text-danger'],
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
                    <form method="GET" action="{{ orgRoute('admin.quiz.index') }}" class="row g-2 align-items-end" id="quizFilters">
                        <div class="col-md-4">
                            <label class="form-label small text-muted dark:text-gray-400 mb-1" for="quizSearch">Search</label>
                            <input type="text" id="quizSearch" name="search" value="{{ request('search') }}" class="form-control dark:bg-gray-700 dark:text-gray-100" placeholder="Name, email, company, phone">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted dark:text-gray-400 mb-1" for="quizTier">Readiness tier</label>
                            <select id="quizTier" name="tier" class="form-select dark:bg-gray-700 dark:text-gray-100">
                                <option value="">Any</option>
                                @foreach ($tiers as $id => $name)
                                    <option value="{{ $id }}" @selected(request('tier') === $id)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted dark:text-gray-400 mb-1" for="quizFrom">Finished from</label>
                            <input type="date" id="quizFrom" name="date_from" value="{{ request('date_from') }}" class="form-control dark:bg-gray-700 dark:text-gray-100">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted dark:text-gray-400 mb-1" for="quizTo">to</label>
                            <input type="date" id="quizTo" name="date_to" value="{{ request('date_to') }}" class="form-control dark:bg-gray-700 dark:text-gray-100">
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
                                    <th class="dark:text-gray-100">Score</th>
                                    <th class="dark:text-gray-100">Tier</th>
                                    <th class="dark:text-gray-100">Biggest risk</th>
                                    <th class="dark:text-gray-100">Finished</th>
                                    <th class="dark:text-gray-100"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($submissions as $submission)
                                    <tr>
                                        <td class="dark:text-gray-100"><a href="{{ orgRoute('admin.quiz.show', $submission->id) }}" class="fw-semibold text-decoration-none">{{ $submission->full_name }}</a></td>
                                        <td class="dark:text-gray-100">{{ $submission->company_name }}</td>
                                        <td class="dark:text-gray-100">{{ $submission->email }}</td>
                                        <td class="dark:text-gray-100 text-nowrap">{{ $submission->total_score }} / {{ $submission->max_score }} ({{ $submission->percentage }}%)</td>
                                        <td><span class="badge bg-dark">{{ $submission->tier_name }}</span></td>
                                        <td class="dark:text-gray-100">{{ $submission->biggest_risk_category ?: 'None' }}</td>
                                        <td class="dark:text-gray-100 text-nowrap" title="{{ $submission->created_at }}">{{ $submission->created_at?->diffForHumans() }}</td>
                                        <td class="text-end"><a href="{{ orgRoute('admin.quiz.show', $submission->id) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted dark:text-gray-400 py-5">
                                            No finished assessments match these filters.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="mt-3">{{ $submissions->links() }}</div>
        </div>
    </div>
</x-app-layout>
