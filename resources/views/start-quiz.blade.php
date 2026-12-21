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
                                        <span>Next</span>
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
             STEP 8: CLASSIC P23 TWO-COLUMN RESULTS & CHART SYSTEM
             ========================================================== -->
        <div id="stepResults" class="fragile assessment-results-classic" hidden>
            <div class="fragile-funnel-container container">
                <div class="row g-4">
                    <!-- Left Column: Header + Donut Chart + Legend -->
                    <div class="col-lg-6 left-column">
                        <div class="header-section mb-4">
                            <h1>
                                <span id="resEyebrow">YOUR READINESS TIER</span>
                                <span id="resTierTitle" class="typing-text">EARLY EXPLORATION</span>
                            </h1>
                            <p id="resMeta" class="classic-res-meta">Prepared for Company &middot; Target Markets</p>
                            <p id="resTierSummary" class="classic-res-summary"></p>
                        </div>

                        <div class="chart-container d-flex flex-column align-items-start mb-4 mb-lg-0">
                            <div class="chart-section classic-donut-wrap">
                                <svg id="classicDonutSvg" viewBox="0 0 240 240" class="classic-donut-svg" role="img" aria-label="Readiness score breakdown chart"></svg>
                                <div class="classic-donut-center">
                                    <span id="resPercentage" class="classic-donut-pct">0%</span>
                                    <span id="resRawScore" class="classic-donut-pts">0 / 42 pts</span>
                                </div>
                            </div>
                            <ul class="chart-legend" id="classicChartLegend"></ul>
                        </div>

                        <div class="buttons-group no-print">
                            <a id="resCtaLink" href="{{ locale_route('contact') }}" class="btn btn-purple-outline">
                                <span id="resCtaLabel">Book a Strategy Session</span>
                            </a>
                            <button type="button" id="btnPrint" class="btn btn-dark-green">
                                Print / Save PDF <i class="bi bi-printer"></i>
                            </button>
                            <button type="button" id="btnCopySummary" class="btn btn-purple-outline">
                                Copy Summary
                            </button>
                            <button type="button" id="btnRetake" class="btn btn-dark-green">
                                Retake <i class="bi bi-arrow-counterclockwise"></i>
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
                                        <span class="classic-risk-callout__tag">Biggest Immediate Risk</span>
                                        <span class="classic-risk-callout__score" id="classicTopRiskScore">2 / 6</span>
                                    </div>
                                    <div class="classic-risk-callout__title" id="classicTopRiskTitle">Route to market</div>
                                    <p class="classic-risk-callout__desc" id="classicTopRiskDesc"></p>
                                </div>

                                <div class="classic-brief-block" id="classicGapsBlock">
                                    <h3>Priority Gaps to Address</h3>
                                    <div id="classicRisksList" class="classic-gap-list"></div>
                                </div>

                                <div class="classic-brief-block" id="classicStrengthsBlock" hidden>
                                    <h3>Strong Foundations</h3>
                                    <div id="classicStrengthsList" class="classic-strength-pills"></div>
                                </div>

                                <div class="classic-brief-block classic-focus-panel">
                                    <h3>Priority Focus</h3>
                                    <p id="resTierFocus"></p>
                                </div>

                                <div class="classic-brief-block">
                                    <h3>Top Next Steps</h3>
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
