@extends('layouts.quiz-layout')
@section('title', __('quiz.start_title'))

@section('meta')
    <meta name="description" content="{{ __('quiz.meta') }}">
    <meta name="keywords" content="{{ __('quiz.meta') }}">
    <meta name="author" content="Nurudeen O. Daniju">
    <meta name="generator" content="{{ __('quiz.meta_generator') }}">
    <meta property="og:image" content="{{ asset('images/intro-bg.png') }}">
@endsection

@section('content')
    @php
        $t = fn (string $key, array $replace = []) => __('quiz_assessment.ui.' . $key, $replace);
    @endphp
    <section class="main-quiz-section assessment-section">
        <div class="desktop-quiz-bg-overlay no-print">
            <img class="main-quiz-left-bg" src="{{ asset('images/main-quiz-left-bg.png') }}" alt="" />
            <img class="main-quiz-right-bg" src="{{ asset('images/main-quiz-right-bg.png') }}" alt="" />
        </div>

        <!-- Inline Toast -->
        <div id="quizToast" class="quiz-toast no-print" role="status" aria-live="polite" hidden>
            <span class="quiz-toast__dot" aria-hidden="true"></span>
            <span id="quizToastMsg"></span>
        </div>

        <!-- ==========================================================
             STEPS 0..7: SIGNATURE P23 QUIZ CARD (INTAKE + 7 CATEGORIES)
             ========================================================== -->
        <div class="main-quiz-card assessment-card" id="assessmentCard">
            <div class="quiz-card-container">
                <div class="main-quiz-header">
                    <div class="quiz-header">
                        <div class="question-number-circle" id="questionNumber">01</div>
                        <div class="progress-container">
                            <div class="progress-bar-fill" id="progressBar" style="width: 12.5%"></div>
                            <span class="progress-text" id="progressText">{{ $t('step_of', ['current' => '01', 'total' => '08']) }}</span>
                        </div>
                        <h1 class="question-text" id="questionText">{{ $t('intro_title') }}</h1>
                        <p class="assessment-header-sub" id="headerSubtitle">
                            {{ $t('intro_sub') }}
                        </p>
                    </div>
                </div>

                <div class="main-quiz-body assessment-body">
                    <div class="quiz-body-container assessment-body-container">

                        <!-- STEP 0: BUSINESS PROFILE INTAKE -->
                        <div id="stepIntake" class="assessment-panel">
                            <form id="intakeForm" method="POST" action="javascript:void(0)" novalidate>
                                <div id="intakeError" class="assessment-error" role="alert" hidden>
                                    <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                    <span id="intakeErrorText">{{ $t('error_required') }}</span>
                                </div>

                                <div class="assessment-form-grid">
                                    <div class="assessment-field">
                                        <label for="fullName">{{ $t('full_name') }} <span class="req">*</span></label>
                                        <input type="text" id="fullName" name="full_name" required maxlength="255" autocomplete="name" placeholder="{{ $t('full_name_ph') }}" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="email">{{ $t('email') }} <span class="req">*</span></label>
                                        <input type="email" id="email" name="email" required maxlength="255" autocomplete="email" placeholder="{{ $t('email_ph') }}" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="phone">{{ $t('phone') }} <span class="opt">{{ $t('optional') }}</span></label>
                                        <input type="tel" id="phone" name="phone" maxlength="50" autocomplete="tel" placeholder="{{ $t('phone_ph') }}" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="companyName">{{ $t('company_name') }} <span class="req">*</span></label>
                                        <input type="text" id="companyName" name="company_name" required maxlength="255" autocomplete="organization" placeholder="{{ $t('company_name_ph') }}" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="website">{{ $t('website') }} <span class="opt">{{ $t('optional') }}</span></label>
                                        <input type="text" inputmode="url" id="website" name="website" maxlength="2048" autocomplete="url" placeholder="{{ $t('website_ph') }}" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="role">{{ $t('role') }} <span class="opt">{{ $t('optional') }}</span></label>
                                        <input type="text" id="role" name="role" maxlength="255" autocomplete="organization-title" placeholder="{{ $t('role_ph') }}" />
                                    </div>
                                    <div class="assessment-field assessment-field--full">
                                        <label for="industry">{{ $t('industry') }} <span class="opt">{{ $t('optional') }}</span></label>
                                        <input type="text" id="industry" name="industry" maxlength="255" placeholder="{{ $t('industry_ph') }}" />
                                    </div>
                                    <div class="assessment-field assessment-field--full">
                                        <label>{{ $t('markets') }} <span class="opt">{{ $t('markets_hint') }}</span></label>
                                        <div id="marketsGrid" class="markets-pill-grid" role="group" aria-label="{{ $t('markets_group') }}"></div>
                                    </div>
                                    <div class="assessment-field assessment-field--full">
                                        <label for="plans">{{ $t('plans') }} <span class="opt">{{ $t('optional') }}</span></label>
                                        <textarea id="plans" name="expansion_plans" rows="3" maxlength="3000" placeholder="{{ $t('plans_ph') }}"></textarea>
                                    </div>
                                    {{-- Hidden from people; bots that fill every field are ignored by the server. --}}
                                    <div class="quiz-hp" aria-hidden="true">
                                        <label for="companyFax">Company fax</label>
                                        <input type="text" id="companyFax" name="company_fax" tabindex="-1" autocomplete="off" />
                                    </div>
                                </div>

                                <div class="assessment-footer-bar assessment-footer-bar--intake">
                                    <button type="button" id="btnIntakeNext" class="btn next-question-btn assessment-primary-btn">
                                        <span>{{ $t('next') }}</span>
                                        <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- STEPS 1..7: CATEGORY QUESTIONS (2 PER STEP) -->
                        <div id="stepCategory" class="assessment-panel" hidden>
                            <div id="cat5NaWrapper" class="cat5-na-box" hidden>
                                <label class="cat5-na-label">
                                    <input type="checkbox" id="cat5NaCheckbox" />
                                    <span>
                                        <strong>{{ $t('na_title') }}</strong>
                                        <small>{{ $t('na_desc') }}</small>
                                    </span>
                                </label>
                            </div>

                            <div id="questionsContainer" class="category-questions-stack"></div>

                            <div id="assessmentError" class="assessment-error" role="alert" hidden>
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>{{ $t('answer_both') }}</span>
                            </div>

                            <div id="submitError" class="assessment-error" role="alert" hidden>
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span id="submitErrorText"></span>
                            </div>

                            <div class="assessment-footer-bar">
                                <button type="button" id="btnPrev" class="btn assessment-back-btn">
                                    <i class="bi bi-arrow-left me-2" aria-hidden="true"></i>
                                    <span>{{ $t('back') }}</span>
                                </button>
                                <button type="button" id="btnNext" class="btn next-question-btn assessment-primary-btn">
                                    <span id="btnNextLabel">{{ $t('next_category') }}</span>
                                    <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <!-- ==========================================================
             STEP 8: CLASSIC P23 TWO-COLUMN RESULTS & CHART SYSTEM
             ========================================================== -->
        <div id="stepResults" class="fragile assessment-results-classic" hidden>
            <div class="fragile-funnel-container container">
                <div class="row g-4">
                    <!-- Left Column: Header + Donut Chart + Legend -->
                    <div class="col-lg-6 left-column">
                        <div class="header-section mb-4">
                            <h1>
                                <span id="resEyebrow">{{ $t('readiness_tier') }}</span>
                                <span id="resTierTitle" class="typing-text"></span>
                            </h1>
                            <p id="resMeta" class="classic-res-meta"></p>
                            <p id="resTierSummary" class="classic-res-summary"></p>
                        </div>

                        <div class="chart-container d-flex flex-column align-items-start mb-4 mb-lg-0">
                            <div class="chart-section classic-donut-wrap">
                                <svg id="classicDonutSvg" viewBox="0 0 240 240" class="classic-donut-svg" role="img" aria-label="{{ $t('breakdown_title') }}"></svg>
                                <div class="classic-donut-center">
                                    <span id="resPercentage" class="classic-donut-pct">0%</span>
                                    <span id="resRawScore" class="classic-donut-pts"></span>
                                </div>
                            </div>
                            <ul class="chart-legend" id="classicChartLegend"></ul>
                        </div>

                        <div class="buttons-group no-print">
                            <a id="resCtaLink" href="{{ locale_route('contact') }}" class="btn btn-purple-outline">
                                <span id="resCtaLabel"></span>
                            </a>
                            <button type="button" id="btnPrint" class="btn btn-dark-green">
                                {{ $t('print') }} <i class="bi bi-printer" aria-hidden="true"></i>
                            </button>
                            <button type="button" id="btnCopySummary" class="btn btn-purple-outline">
                                {{ $t('copy') }}
                            </button>
                            <button type="button" id="btnRetake" class="btn btn-dark-green">
                                {{ $t('retake') }} <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Right Column: Animated Metric Bars + Right Panel -->
                    <div class="col-lg-6 right-column">
                        <div class="metrics-section mb-4" id="classicMetricsSection"></div>

                        <div class="right-panel">
                            <div class="edge-shape"></div>

                            <div class="right-panel-container classic-brief">
                                <div class="classic-risk-callout" id="classicTopRisk">
                                    <div class="classic-risk-callout__head">
                                        <span class="classic-risk-callout__tag" id="classicTopRiskTag">{{ $t('risk_kicker') }}</span>
                                        <span class="classic-risk-callout__score" id="classicTopRiskScore"></span>
                                    </div>
                                    <div class="classic-risk-callout__title" id="classicTopRiskTitle"></div>
                                    <p class="classic-risk-callout__desc" id="classicTopRiskDesc"></p>
                                </div>

                                <div class="classic-brief-block" id="classicGapsBlock">
                                    <h3>{{ $t('priority_gaps_heading') }}</h3>
                                    <div id="classicRisksList" class="classic-gap-list"></div>
                                </div>

                                <div class="classic-brief-block" id="classicStrengthsBlock" hidden>
                                    <h3>{{ $t('strong_foundations_heading') }}</h3>
                                    <div id="classicStrengthsList" class="classic-strength-pills"></div>
                                </div>

                                <div class="classic-brief-block classic-focus-panel">
                                    <h3>{{ $t('priority_focus') }}</h3>
                                    <p id="resTierFocus"></p>
                                </div>

                                <div class="classic-brief-block">
                                    <h3>{{ $t('top_next_steps_heading') }}</h3>
                                    <ol id="classicNextStepsList" class="classic-steps-list"></ol>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('include.quiz-questions-js')
    </section>
@endsection
