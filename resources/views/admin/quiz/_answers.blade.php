{{-- The 7 categories with each question and the answer given. Expects $categories. --}}
@foreach ($categories as $category)
    @php
        $reached = $category['reached'] ?? true;
        $na = $category['na'] ?? false;
        $bandTone = ['red' => 'danger', 'amber' => 'warning', 'green' => 'success'][$category['band'] ?? ''] ?? 'secondary';
    @endphp
    <div class="card border-0 shadow-sm dark:bg-gray-800 dark-transition mb-3 {{ $reached ? '' : 'opacity-75' }}">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
            <h6 class="mb-0 text-dark dark:text-gray-100">{{ $category['id'] }}. {{ $category['title'] }}</h6>
            @if ($na)
                <span class="badge bg-secondary">Not applicable (direct entry)</span>
            @elseif (array_key_exists('score', $category) && $category['score'] !== null)
                <span class="badge bg-{{ $bandTone }} {{ $bandTone === 'warning' ? 'text-dark' : '' }}">{{ $category['score'] }} / 6</span>
            @elseif (!$reached)
                <span class="badge bg-secondary">Not reached</span>
            @endif
        </div>
        <div class="card-body">
            @if (!empty($category['headline']))
                <p class="small text-muted dark:text-gray-400 mb-2">{{ $category['headline'] }}</p>
            @endif
            @if (!$reached && !$na)
                <p class="text-muted dark:text-gray-400 mb-0">They never got to this category.</p>
            @elseif ($na)
                <p class="text-muted dark:text-gray-400 mb-0">Marked not applicable: they plan to enter directly, without distributors or local partners.</p>
            @else
                <dl class="row mb-0">
                    @foreach ($category['questions'] as $question)
                        <dt class="col-sm-8 text-muted dark:text-gray-400 fw-normal">{{ $question['text'] }}</dt>
                        <dd class="col-sm-4 text-dark dark:text-gray-100">
                            @if ($question['value'] === null)
                                <span class="text-muted">Not answered</span>
                            @else
                                {{ $question['value'] }}: {{ $question['answer'] }}
                            @endif
                        </dd>
                    @endforeach
                </dl>
            @endif
        </div>
    </div>
@endforeach
