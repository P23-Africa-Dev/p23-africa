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
                        <span class="assessment-step-kicker" id="stepKicker">{{ $t('intro_kicker') }}</span>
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
                            <form id="intakeForm" novalidate>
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

                                <p class="assessment-privacy-note">
                                    {!! $t('privacy', ['link' => '<a href="' . e(locale_route('privacy')) . '" target="_blank" rel="noopener">' . e($t('privacy_link')) . '</a>']) !!}
                                </p>

                                <div class="assessment-footer-bar assessment-footer-bar--intake">
                                    <p class="assessment-hint-note">{{ $t('intake_hint') }}</p>
                                    <button type="submit" class="btn next-question-btn assessment-primary-btn">
                                        <span>{{ $t('start') }}</span>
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
             STEP 8: INSTANT DYNAMIC READINESS SCORECARD
             ========================================================== -->
        <div id="stepResults" class="scorecard-wrapper" hidden>
            <!-- Executive Summary Card -->
            <div class="scorecard-card print-break-inside">
                <div class="scorecard-banner">
                    <div>
                        <div class="scorecard-kicker">{{ $t('scorecard_kicker') }}</div>
                        <h1 id="resGreeting" class="scorecard-title"></h1>
                        <p id="resMeta" class="scorecard-meta"></p>
                    </div>
                    <div class="scorecard-date-col">
                        <div id="resDate"></div>
                        <div class="scorecard-confidential">{{ $t('confidential') }}</div>
                    </div>
                </div>

                <div class="scorecard-summary-grid">
                    <div class="scorecard-gauge-col">
                        <div class="scorecard-gauge">
                            <svg viewBox="0 0 180 180" aria-hidden="true">
                                <circle cx="90" cy="90" r="76" stroke="#e2e8f0" stroke-width="14" fill="none"></circle>
                                <circle id="gaugeProgress" class="gauge-circle" cx="90" cy="90" r="76" stroke="#0a3d43" stroke-width="14" fill="none" stroke-linecap="round" stroke-dasharray="477.52" stroke-dashoffset="477.52"></circle>
                            </svg>
                            <div class="scorecard-gauge-center">
                                <span id="resPercentage" class="scorecard-pct">0%</span>
                                <span id="resRawScore" class="scorecard-raw"></span>
                            </div>
                        </div>
                    </div>

                    <div class="scorecard-tier-col">
                        <div class="scorecard-tier-meta">
                            <span id="resTierBadge" class="scorecard-tier-badge">{{ $t('readiness_tier') }}</span>
                            <span id="resTierRange" class="scorecard-tier-range"></span>
                        </div>
                        <h2 id="resTierTitle" class="scorecard-tier-title"></h2>
                        <p id="resTierSummary" class="scorecard-tier-summary"></p>

                        <div class="scorecard-focus-box">
                            <div class="scorecard-focus-label">{{ $t('priority_focus') }}</div>
                            <p id="resTierFocus" class="scorecard-focus-text"></p>
                        </div>

                        <div class="scorecard-cta-wrap no-print">
                            <a id="resCtaLink" href="{{ locale_route('contact') }}" class="btn next-question-btn assessment-primary-btn scorecard-cta-btn">
                                <span id="resCtaLabel"></span>
                                <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Single Biggest Immediate Risk Banner -->
            <div id="riskBanner" class="scorecard-risk-banner print-break-inside">
                <div class="scorecard-risk-icon" aria-hidden="true">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
                <div>
                    <div id="riskKicker" class="scorecard-risk-kicker">{{ $t('risk_kicker') }}</div>
                    <div id="riskCategoryName" class="scorecard-risk-cat"></div>
                    <p id="riskHeadline" class="scorecard-risk-headline"></p>
                </div>
            </div>

            <!-- Horizontal Bar Chart Card -->
            <div class="scorecard-card scorecard-section-pad print-break-inside">
                <div class="scorecard-section-head">
                    <div>
                        <h3 class="scorecard-section-title">{{ $t('breakdown_title') }}</h3>
                        <p class="scorecard-section-sub">{{ $t('breakdown_sub') }}</p>
                    </div>
                    <div class="scorecard-legend">
                        <span><i class="dot dot--red"></i>{{ $t('legend_red') }}</span>
                        <span><i class="dot dot--amber"></i>{{ $t('legend_amber') }}</span>
                        <span><i class="dot dot--green"></i>{{ $t('legend_green') }}</span>
                        <span><i class="dot dot--na"></i>{{ $t('legend_na') }}</span>
                    </div>
                </div>
                <div id="barChartContainer" class="scorecard-bars"></div>
            </div>

            <!-- Detailed Category Feedback Cards -->
            <div class="scorecard-feedback-section">
                <h3 class="scorecard-section-title mb-3">{{ $t('feedback_title') }}</h3>
                <div id="feedbackCardsContainer" class="scorecard-feedback-grid"></div>
            </div>

            <!-- Utility Action Bar -->
            <div class="scorecard-card scorecard-actions-bar no-print">
                <div class="scorecard-actions-left">
                    <button type="button" id="btnPrint" class="btn scorecard-util-dark">
                        <i class="bi bi-printer me-2" aria-hidden="true"></i>{{ $t('print') }}
                    </button>
                    <button type="button" id="btnCopySummary" class="btn scorecard-util-outline">
                        <i class="bi bi-clipboard me-2" aria-hidden="true"></i>{{ $t('copy') }}
                    </button>
                </div>
                <button type="button" id="btnRetake" class="btn scorecard-util-ghost">
                    <i class="bi bi-arrow-counterclockwise me-2" aria-hidden="true"></i>{{ $t('retake') }}
                </button>
            </div>
        </div>

        @include('include.quiz-questions-js')
    </section>
@endsection
