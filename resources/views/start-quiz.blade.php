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
    <section class="main-quiz-section assessment-section">
        <div class="desktop-quiz-bg-overlay no-print">
            <img class="main-quiz-left-bg" src="{{ asset('images/main-quiz-left-bg.png') }}" alt="" />
            <img class="main-quiz-right-bg" src="{{ asset('images/main-quiz-right-bg.png') }}" alt="" />
        </div>

        <!-- Inline Toast -->
        <div id="quizToast" class="quiz-toast no-print" role="status" aria-live="polite" hidden>
            <span class="quiz-toast__dot" aria-hidden="true"></span>
            <span id="quizToastMsg">Action completed.</span>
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
                            <span class="progress-text" id="progressText">01 of 08</span>
                        </div>
                        <span class="assessment-step-kicker" id="stepKicker">Executive Diagnostic &middot; ~4 Minutes</span>
                        <h1 class="question-text" id="questionText">LET'S START WITH YOUR BUSINESS</h1>
                        <p class="assessment-header-sub" id="headerSubtitle">
                            Before we assess your African expansion readiness, tell us a little about your company and your plans.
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
                                    <span id="intakeErrorText">Please fill in the required fields.</span>
                                </div>

                                <div class="assessment-form-grid">
                                    <div class="assessment-field">
                                        <label for="fullName">Full name <span class="req">*</span></label>
                                        <input type="text" id="fullName" name="full_name" required autocomplete="name" placeholder="e.g. Sarah Jenkins" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="email">Work email <span class="req">*</span></label>
                                        <input type="email" id="email" name="email" required autocomplete="email" placeholder="e.g. sarah@company.com" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="phone">Number / Phone</label>
                                        <input type="tel" id="phone" name="phone" autocomplete="tel" placeholder="e.g. +44 7700 900077" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="companyName">Company name <span class="req">*</span></label>
                                        <input type="text" id="companyName" name="company_name" required autocomplete="organization" placeholder="e.g. Meridian Industrial Group" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="website">Website <span class="opt">(optional)</span></label>
                                        <input type="url" id="website" name="website" autocomplete="url" placeholder="https://www.company.com" />
                                    </div>
                                    <div class="assessment-field">
                                        <label for="role">Role</label>
                                        <input type="text" id="role" name="role" autocomplete="organization-title" placeholder="e.g. VP International Expansion / CEO" />
                                    </div>
                                    <div class="assessment-field assessment-field--full">
                                        <label for="industry">Industry</label>
                                        <input type="text" id="industry" name="industry" placeholder="e.g. Clean Energy, FMCG, Manufacturing, FinTech, Agri-tech" />
                                    </div>
                                    <div class="assessment-field assessment-field--full">
                                        <label>Which markets are you interested in? <span class="opt">(select all that apply)</span></label>
                                        <div id="marketsGrid" class="markets-pill-grid" role="group" aria-label="Target African markets"></div>
                                    </div>
                                    <div class="assessment-field assessment-field--full">
                                        <label for="plans">African expansion plans</label>
                                        <textarea id="plans" name="expansion_plans" rows="3" placeholder="Briefly describe your goals, timeline, and what you hope to achieve in Africa..."></textarea>
                                    </div>
                                </div>

                                <div class="assessment-footer-bar assessment-footer-bar--intake">
                                    <!-- <p class="assessment-hint-note">14 diagnostic questions across 7 readiness categories &middot; Instant tailored scorecard.</p> -->
                                    <button type="submit" class="btn next-question-btn assessment-primary-btn">
                                        <span>Next Assessment</span>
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
                                        <strong>Not applicable: we plan to enter directly without distributors or local partners</strong>
                                        <small>If checked, Category 5 is excluded from your total score (adjusted to out of 36 points) and marked N/A in your results report.</small>
                                    </span>
                                </label>
                            </div>

                            <div id="questionsContainer" class="category-questions-stack"></div>

                            <div id="assessmentError" class="assessment-error" role="alert" hidden>
                                <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                <span>Please select an answer for both questions before continuing.</span>
                            </div>

                            <div class="assessment-footer-bar">
                                <button type="button" id="btnPrev" class="btn assessment-back-btn">
                                    <i class="bi bi-arrow-left me-2" aria-hidden="true"></i>
                                    <span>Back</span>
                                </button>
                                <button type="button" id="btnNext" class="btn next-question-btn assessment-primary-btn">
                                    <span id="btnNextLabel">Next Category</span>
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
                        <div class="scorecard-kicker">Executive Readiness Scorecard</div>
                        <h1 id="resGreeting" class="scorecard-title">African Market Entry Assessment Results</h1>
                        <p id="resMeta" class="scorecard-meta">Prepared for Company &middot; Target Markets</p>
                    </div>
                    <div class="scorecard-date-col">
                        <div id="resDate"></div>
                        <div class="scorecard-confidential">Confidential Diagnostic</div>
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
                                <span id="resRawScore" class="scorecard-raw">0 / 42 pts</span>
                            </div>
                        </div>
                    </div>

                    <div class="scorecard-tier-col">
                        <div class="scorecard-tier-meta">
                            <span id="resTierBadge" class="scorecard-tier-badge">Readiness Tier</span>
                            <span id="resTierRange" class="scorecard-tier-range">0%–33%</span>
                        </div>
                        <h2 id="resTierTitle" class="scorecard-tier-title">Building Momentum</h2>
                        <p id="resTierSummary" class="scorecard-tier-summary"></p>

                        <div class="scorecard-focus-box">
                            <div class="scorecard-focus-label">Priority Focus</div>
                            <p id="resTierFocus" class="scorecard-focus-text"></p>
                        </div>

                        <div class="scorecard-cta-wrap no-print">
                            <a id="resCtaLink" href="{{ locale_route('contact') }}" class="btn next-question-btn assessment-primary-btn scorecard-cta-btn">
                                <span id="resCtaLabel">Book a Strategy Session</span>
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
                    <div class="scorecard-risk-kicker">Your Single Biggest Immediate Risk</div>
                    <div id="riskCategoryName" class="scorecard-risk-cat">Category Name</div>
                    <p id="riskHeadline" class="scorecard-risk-headline"></p>
                </div>
            </div>

            <!-- Horizontal Bar Chart Card -->
            <div class="scorecard-card scorecard-section-pad print-break-inside">
                <div class="scorecard-section-head">
                    <div>
                        <h3 class="scorecard-section-title">Readiness Breakdown by Category</h3>
                        <p class="scorecard-section-sub">Score out of 6 points per applicable category</p>
                    </div>
                    <div class="scorecard-legend">
                        <span><i class="dot dot--red"></i>0–2 Priority Gap</span>
                        <span><i class="dot dot--amber"></i>3–4 Needs Work</span>
                        <span><i class="dot dot--green"></i>5–6 Strong</span>
                        <span><i class="dot dot--na"></i>N/A</span>
                    </div>
                </div>
                <div id="barChartContainer" class="scorecard-bars"></div>
            </div>

            <!-- Detailed Category Feedback Cards -->
            <div class="scorecard-feedback-section">
                <h3 class="scorecard-section-title mb-3">Detailed Category Feedback &amp; Next Steps</h3>
                <div id="feedbackCardsContainer" class="scorecard-feedback-grid"></div>
            </div>

            <!-- Utility Action Bar -->
            <div class="scorecard-card scorecard-actions-bar no-print">
                <div class="scorecard-actions-left">
                    <button type="button" id="btnPrint" class="btn scorecard-util-dark">
                        <i class="bi bi-printer me-2" aria-hidden="true"></i>Print / Save as PDF
                    </button>
                    <button type="button" id="btnCopySummary" class="btn scorecard-util-outline">
                        <i class="bi bi-clipboard me-2" aria-hidden="true"></i>Copy Summary
                    </button>
                </div>
                <button type="button" id="btnRetake" class="btn scorecard-util-ghost">
                    <i class="bi bi-arrow-counterclockwise me-2" aria-hidden="true"></i>Retake Assessment
                </button>
            </div>
        </div>

        @include('include.quiz-questions-js')
    </section>
@endsection
