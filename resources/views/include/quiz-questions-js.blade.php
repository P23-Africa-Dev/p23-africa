@php
    $quizDefinition = \App\Support\QuizAssessment::definition();
@endphp
<script>
    (function () {
        'use strict';

        const DEF = @json($quizDefinition);
        const T = DEF.ui || {};
        const MARKETS = DEF.markets || [];
        const SCORE_OPTIONS = DEF.score_options || [];
        const CATEGORIES = DEF.categories || [];
        const TOTAL_STEPS = CATEGORIES.length + 1; // business profile + one step per category
        const URLS = {
            submit: @json(locale_route('quiz.submit')),
            draft: @json(locale_route('quiz.draft')),
            token: @json(route('contact.token')),
            contact: @json(locale_route('contact'))
        };
        const DATE_LOCALES = { en: 'en-GB', fr: 'fr-FR', de: 'de-DE', nl: 'nl-NL' };
        const HONEYPOT = 'company_fax';

        // Progress saving (like the contact form): each step is stored on the server
        // as the visitor moves on, and a copy stays in this browser so a reload or a
        // later visit carries on where they left off. Cleared once the scorecard is shown.
        const STORAGE_KEY = 'p23QuizDraft';
        const STORAGE_MAX_AGE = 30 * 24 * 60 * 60 * 1000;

        const fmt = (text, vars) => String(text || '').replace(/:([a-z_]+)/gi, (match, key) => (
            Object.prototype.hasOwnProperty.call(vars || {}, key) ? String(vars[key]) : match
        ));
        const pad = (n) => String(n).padStart(2, '0');
        const newUuid = () => {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') return window.crypto.randomUUID();
            const bytes = window.crypto && window.crypto.getRandomValues
                ? window.crypto.getRandomValues(new Uint8Array(16))
                : Uint8Array.from({ length: 16 }, () => Math.floor(Math.random() * 256));
            bytes[6] = (bytes[6] & 0x0f) | 0x40;
            bytes[8] = (bytes[8] & 0x3f) | 0x80;
            const hex = Array.from(bytes).map((b) => b.toString(16).padStart(2, '0')).join('');
            return hex.slice(0, 8) + '-' + hex.slice(8, 12) + '-' + hex.slice(12, 16) + '-' + hex.slice(16, 20) + '-' + hex.slice(20);
        };
        const make = (tag, className, text) => {
            const node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined && text !== null) node.textContent = text;
            return node;
        };

        const emptyIntake = () => ({
            fullName: '', email: '', phone: '', companyName: '', website: '', role: '', industry: '', plans: ''
        });

        const state = {
            draftKey: newUuid(),
            currentStep: 0, // 0 = business profile, 1..7 = categories, 8 = results
            reachedStep: 0,
            selectedMarkets: new Set(),
            intake: emptyIntake(),
            answers: {},
            cat5NA: false,
            submitting: false,
            result: null,
            bookingUrl: null
        };

        const $ = (id) => document.getElementById(id);
        const el = {
            card: $('assessmentCard'),
            stepIntake: $('stepIntake'),
            stepCategory: $('stepCategory'),
            stepResults: $('stepResults'),
            qNum: $('questionNumber'),
            progressBar: $('progressBar'),
            progressText: $('progressText'),
            stepKicker: $('stepKicker'),
            qText: $('questionText'),
            headerSub: $('headerSubtitle'),
            marketsGrid: $('marketsGrid'),
            intakeForm: $('intakeForm'),
            intakeError: $('intakeError'),
            intakeErrorText: $('intakeErrorText'),
            cat5NaWrapper: $('cat5NaWrapper'),
            cat5NaCheckbox: $('cat5NaCheckbox'),
            questionsContainer: $('questionsContainer'),
            assessmentError: $('assessmentError'),
            submitError: $('submitError'),
            submitErrorText: $('submitErrorText'),
            btnPrev: $('btnPrev'),
            btnNext: $('btnNext'),
            btnNextLabel: $('btnNextLabel'),
            toast: $('quizToast'),
            toastMsg: $('quizToastMsg')
        };
        const FIELD_IDS = {
            fullName: 'fullName', email: 'email', phone: 'phone', companyName: 'companyName',
            website: 'website', role: 'role', industry: 'industry', plans: 'plans'
        };

        let toastTimer = null;
        function showToast(msg) {
            if (!el.toast || !el.toastMsg) return;
            el.toastMsg.textContent = msg;
            el.toast.hidden = false;
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => { el.toast.hidden = true; }, 4000);
        }

        function scrollToTop() {
            const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
        }

        // ---------- Saved progress in this browser ----------

        function rememberLocally() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({
                    savedAt: Date.now(),
                    key: state.draftKey,
                    step: state.currentStep,
                    reached: state.reachedStep,
                    intake: state.intake,
                    markets: Array.from(state.selectedMarkets),
                    answers: state.answers,
                    cat5NA: state.cat5NA
                }));
            } catch (e) { /* storage blocked or full */ }
        }

        function forgetLocally() {
            try { localStorage.removeItem(STORAGE_KEY); } catch (e) { /* storage blocked */ }
        }

        function readLocal() {
            try {
                const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
                if (!saved || !saved.savedAt || Date.now() - saved.savedAt > STORAGE_MAX_AGE) return null;
                if (!/^[0-9a-f-]{36}$/i.test(String(saved.key || ''))) return null;
                return saved;
            } catch (e) {
                return null;
            }
        }

        // ---------- Server requests ----------

        const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        async function refreshToken() {
            try {
                const response = await fetch(URLS.token, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                    cache: 'no-store'
                });
                if (!response.ok) return false;
                const data = await response.json();
                if (!data.token) return false;
                document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.token);
                return true;
            } catch (e) {
                return false;
            }
        }

        function postJson(url, body, keepalive) {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: Boolean(keepalive),
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken()
                },
                body: JSON.stringify(body)
            });
        }

        function payload() {
            const honeypot = document.getElementById('companyFax');
            const body = {
                draft_key: state.draftKey,
                full_name: state.intake.fullName,
                email: state.intake.email,
                phone: state.intake.phone,
                company_name: state.intake.companyName,
                website: state.intake.website,
                role: state.intake.role,
                industry: state.intake.industry,
                target_markets: Array.from(state.selectedMarkets),
                expansion_plans: state.intake.plans,
                cat5_na: state.cat5NA,
                answers: state.answers
            };
            body[HONEYPOT] = honeypot ? honeypot.value : '';
            return body;
        }

        // reachedStep follows the page's "N of 8": 1 = business profile, 2..8 = categories.
        function saveDraft(reachedStep, flags) {
            flags = flags || {};
            try {
                const body = payload();
                body.reached_step = reachedStep;
                if (flags.submitAttempted) body.submit_attempted = true;
                if (flags.submitFailed !== undefined) body.submit_failed = Boolean(flags.submitFailed);
                postJson(URLS.draft, body, true)
                    .then(async (response) => {
                        // Expired page token: get a fresh one and save again, once.
                        if (response.status === 419 && await refreshToken()) {
                            body.draft_key = state.draftKey;
                            await postJson(URLS.draft, body, true);
                        }
                    })
                    .catch(() => {});
            } catch (e) {
                // Saving progress must never break the assessment.
            }
        }

        // ---------- Rendering ----------

        function renderMarketPills() {
            el.marketsGrid.innerHTML = '';
            MARKETS.forEach((market) => {
                const selected = state.selectedMarkets.has(market.value);
                const btn = make('button', 'market-pill' + (selected ? ' is-selected' : ''), (selected ? '✓ ' : '') + market.label);
                btn.type = 'button';
                btn.setAttribute('aria-pressed', selected ? 'true' : 'false');
                btn.addEventListener('click', () => {
                    if (state.selectedMarkets.has(market.value)) {
                        state.selectedMarkets.delete(market.value);
                    } else {
                        state.selectedMarkets.add(market.value);
                    }
                    renderMarketPills();
                    rememberLocally();
                });
                el.marketsGrid.appendChild(btn);
            });
        }

        function fillIntakeFields() {
            Object.keys(FIELD_IDS).forEach((key) => {
                const input = document.getElementById(FIELD_IDS[key]);
                if (input) input.value = state.intake[key] || '';
            });
        }

        function readIntakeFields() {
            const intake = emptyIntake();
            Object.keys(FIELD_IDS).forEach((key) => {
                const input = document.getElementById(FIELD_IDS[key]);
                intake[key] = input ? input.value.trim() : '';
            });
            return intake;
        }

        function updateHeader() {
            const stepNum = state.currentStep + 1;
            el.qNum.textContent = pad(stepNum);
            el.progressBar.style.width = ((stepNum / TOTAL_STEPS) * 100) + '%';
            el.progressText.textContent = fmt(T.step_of, { current: pad(stepNum), total: pad(TOTAL_STEPS) });

            if (state.currentStep === 0) {
                el.qNum.textContent = '01';
                el.progressBar.style.width = '12.5%';
                el.progressText.textContent = '01 of 08';
                if (el.stepKicker) el.stepKicker.textContent = 'Executive Diagnostic · ~4 Minutes';
                el.qText.textContent = "LET'S START WITH YOUR BUSINESS";
                el.headerSub.textContent = 'Before we assess your African expansion readiness, tell us a little about your company and your plans.';
            } else if (state.currentStep >= 1 && state.currentStep <= 7) {
                const stepNum = state.currentStep + 1;
                const cat = CATEGORIES[state.currentStep - 1];
                el.qNum.textContent = String(stepNum).padStart(2, '0');
                el.progressBar.style.width = ((stepNum / 8) * 100) + '%';
                el.progressText.textContent = String(stepNum).padStart(2, '0') + ' of 08';
                if (el.stepKicker) el.stepKicker.textContent = 'Category ' + cat.id + ' of 7 · 2 Questions';
                el.qText.textContent = cat.title.toUpperCase();
                el.headerSub.textContent = 'Select the option that most accurately reflects your current stage for each question.';
            }
            const cat = CATEGORIES[state.currentStep - 1];
            el.stepKicker.textContent = fmt(T.category_kicker, { id: cat.id, total: CATEGORIES.length });
            el.qText.textContent = cat.title.toUpperCase();
            el.headerSub.textContent = T.category_sub;
        }

        function renderCategoryStep() {
            const cat = CATEGORIES[state.currentStep - 1];
            const isOptional = Boolean(cat.isOptionalNA);
            el.cat5NaWrapper.hidden = !isOptional;
            if (isOptional) el.cat5NaCheckbox.checked = state.cat5NA;

            const isDisabled = isOptional && state.cat5NA;
            el.assessmentError.hidden = true;
            el.questionsContainer.innerHTML = '';

            cat.questions.forEach((q) => {
                const selectedVal = state.answers[q.id];
                const block = make('div', 'assessment-q-block' + (isDisabled ? ' is-disabled' : ''));
                block.appendChild(make('h3', 'assessment-q-title', q.text));

                const grid = make('div', 'assessment-options-grid');
                grid.setAttribute('role', 'group');
                grid.setAttribute('aria-label', q.text);

                SCORE_OPTIONS.forEach((opt) => {
                    const isActive = selectedVal === opt.value;
                    const card = make('button', 'answer-item assessment-option-card' + (isActive ? ' selected' : ''));
                    card.type = 'button';
                    card.disabled = isDisabled;
                    card.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    card.appendChild(make('span', 'answer-letter assessment-score-badge', opt.value));
                    const copy = make('span', 'assessment-option-copy');
                    copy.appendChild(make('span', 'assessment-option-label', opt.label));
                    copy.appendChild(make('span', 'assessment-option-desc', opt.desc));
                    card.appendChild(copy);
                    card.addEventListener('click', () => {
                        state.answers[q.id] = opt.value;
                        rememberLocally();
                        renderCategoryStep();
                    });
                    grid.appendChild(card);
                });

                block.appendChild(grid);
                el.questionsContainer.appendChild(block);
            });

            el.btnNextLabel.textContent = state.currentStep === CATEGORIES.length ? T.view_results : T.next_category;
        }

        function renderResults(result) {
            const displayName = state.intake.fullName || T.default_name;
            const displayCompany = state.intake.companyName || T.default_company;
            const marketLabels = MARKETS.filter((m) => state.selectedMarkets.has(m.value)).map((m) => m.label);

            $('resGreeting').textContent = fmt(T.prepared_for, { name: displayName });
            $('resMeta').textContent = displayCompany + ' · ' + fmt(T.target_markets, {
                markets: marketLabels.length ? marketLabels.join(', ') : T.african_markets
            });

            const percentage = Math.round((totalScore / maxPossible) * 100);
            const tier = getTierForPercentage(percentage);

            const displayName = state.intake.fullName.trim() || 'Executive';
            const displayCompany = state.intake.companyName.trim() || 'Your Company';
            const marketsList = state.selectedMarkets.size > 0
                ? Array.from(state.selectedMarkets).join(', ')
                : 'African Markets';

            document.getElementById('resEyebrow').textContent = 'YOUR READINESS TIER';
            document.getElementById('resTierTitle').textContent = tier.name.toUpperCase();
            document.getElementById('resMeta').textContent = 'Prepared for ' + displayName + ' (' + displayCompany + ') · ' + marketsList;
            document.getElementById('resTierSummary').textContent = tier.summary;
            document.getElementById('resTierFocus').textContent = tier.focus;
            document.getElementById('resCtaLabel').textContent = tier.cta;
            document.getElementById('resCtaLink').setAttribute('href', CONTACT_URL);
            document.getElementById('resPercentage').textContent = percentage + '%';
            document.getElementById('resRawScore').textContent = totalScore + ' / ' + maxPossible + ' pts';

            // Classic P23 Chart Palette matching result-a / result-b / result-c
            const sliceColors = ['#591044', '#118f73', '#b2ee02', '#fcdd0a', '#0a3d43', '#1ed2aa', '#283749'];
            const metricThemes = [
                { bg: 'purple-bg', fill: 'purple', item: 'purple' },
                { bg: 'green-bg', fill: 'green', item: 'green' },
                { bg: 'yellow-bg', fill: 'yellow', item: 'yellow' }
            ];

            // Build Dynamic Donut Chart (SVG) + Classic Legend
            const donutSvg = document.getElementById('classicDonutSvg');
            const legendEl = document.getElementById('classicChartLegend');
            donutSvg.innerHTML = '';
            legendEl.innerHTML = '';

            const radius = 84;
            const circumference = 2 * Math.PI * radius;
            const applicable = catResults.filter((r) => r.score !== null);
            const sumForSlices = applicable.reduce((acc, r) => acc + Math.max(r.score, 0.5), 0) || 1;

            // Background track circle
            const track = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            track.setAttribute('cx', '120');
            track.setAttribute('cy', '120');
            track.setAttribute('r', String(radius));
            track.setAttribute('fill', 'none');
            track.setAttribute('stroke', '#e8efee');
            track.setAttribute('stroke-width', '26');
            donutSvg.appendChild(track);

            let offsetAcc = 0;
            const legendWrap = document.createElement('div');
            legendWrap.className = 'legend d-flex gap-2 flex-column';

            catResults.forEach((item, idx) => {
                const color = item.score === null ? '#cbd5e1' : sliceColors[idx % sliceColors.length];
                if (item.score !== null) {
                    const weight = Math.max(item.score, 0.5) / sumForSlices;
                    const segLen = Math.max(weight * circumference - 3, 2);
                    const seg = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                    seg.setAttribute('cx', '120');
                    seg.setAttribute('cy', '120');
                    seg.setAttribute('r', String(radius));
                    seg.setAttribute('fill', 'none');
                    seg.setAttribute('stroke', color);
                    seg.setAttribute('stroke-width', '26');
                    seg.setAttribute('stroke-dasharray', segLen + ' ' + circumference);
                    seg.setAttribute('stroke-dashoffset', String(-offsetAcc));
                    donutSvg.appendChild(seg);
                    offsetAcc += weight * circumference;
                }

                const li = document.createElement('li');
                const pctText = item.score === null ? 'N/A' : Math.round((item.score / 6) * 100) + '%';
                li.innerHTML =
                    '<div class="color-box" style="background-color:' + color + '"></div>' +
                    '<span>' + item.cat.title + ' <strong>(' + pctText + ')</strong></span>';
                legendWrap.appendChild(li);
            });
            legendEl.appendChild(legendWrap);

            // Build Classic Animated Metric Bars (Right Column Top)
            const metricsEl = document.getElementById('classicMetricsSection');
            metricsEl.innerHTML = '';
            catResults.forEach((item, idx) => {
                const theme = metricThemes[idx % metricThemes.length];
                const pct = item.score === null ? 0 : Math.round((item.score / 6) * 100);
                const labelVal = item.score === null ? 'N/A' : pct + '%';

                const metricDiv = document.createElement('div');
                metricDiv.className = 'metric';
                metricDiv.innerHTML =
                    '<div class="progress-bar-container ' + theme.bg + ' mb-2">' +
                        '<div class="progress-fill ' + theme.fill + '" data-width="' + pct + '%" style="width: 0%;"></div>' +
                    '</div>' +
                    '<div class="metric-item ' + theme.item + '">' +
                        '<div class="color-box"></div>' +
                        '<p>' + item.cat.title + ' <span>' + labelVal + '</span></p>' +
                    '</div>';
                metricsEl.appendChild(metricDiv);
            });
            requestAnimationFrame(() => requestAnimationFrame(() => {
                barContainer.querySelectorAll('.bar-fill').forEach((bar) => { bar.style.width = bar.dataset.target; });
            }));

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    metricsEl.querySelectorAll('.progress-fill').forEach((fill) => {
                        fill.style.width = fill.getAttribute('data-width');
                    });
                });
            });

            // Build Executive Scannable Brief (Right Panel)
            const risksList = document.getElementById('classicRisksList');
            const strengthsBlock = document.getElementById('classicStrengthsBlock');
            const strengthsList = document.getElementById('classicStrengthsList');
            const gapsBlock = document.getElementById('classicGapsBlock');
            const nextList = document.getElementById('classicNextStepsList');

            risksList.innerHTML = '';
            strengthsList.innerHTML = '';
            nextList.innerHTML = '';

            const sortedByNeed = applicable.slice().sort((a, b) => a.score - b.score);
            const lowestCat = sortedByNeed[0];

            if (lowestCat) {
                document.getElementById('classicTopRiskScore').textContent = lowestCat.score + ' / 6';
                document.getElementById('classicTopRiskTitle').textContent = lowestCat.cat.title;
                document.getElementById('classicTopRiskDesc').textContent = lowestCat.cat.feedback[lowestCat.band].headline;
            }

            // Priority gaps (score <= 4, excluding #1 already spotlighted above)
            const otherGaps = sortedByNeed.filter((r) => r.score <= 4 && (!lowestCat || r.cat.id !== lowestCat.cat.id));
            gapsBlock.hidden = otherGaps.length === 0;
            otherGaps.forEach(({ cat, score, band }) => {
                const row = document.createElement('div');
                row.className = 'classic-gap-row';
                row.innerHTML =
                    '<div class="classic-gap-row__top">' +
                        '<span class="classic-gap-row__name">' + cat.title + '</span>' +
                        '<span class="classic-gap-row__pill classic-gap-row__pill--' + band + '">' + score + ' / 6</span>' +
                    '</div>' +
                    '<p class="classic-gap-row__headline">' + cat.feedback[band].headline + '</p>';
                risksList.appendChild(row);
            });

            // Strong foundations (score >= 5) + N/A note
            const strengths = catResults.filter((r) => r.score !== null && r.score >= 5);
            const naItems = catResults.filter((r) => r.score === null);
            strengthsBlock.hidden = strengths.length === 0 && naItems.length === 0;
            strengths.forEach(({ cat, score }) => {
                const pill = document.createElement('span');
                pill.className = 'classic-strength-pill';
                pill.textContent = '✓ ' + cat.title + ' (' + score + '/6)';
                strengthsList.appendChild(pill);
            });
            naItems.forEach(({ cat }) => {
                const pill = document.createElement('span');
                pill.className = 'classic-strength-pill classic-strength-pill--na';
                pill.textContent = cat.title + ' (Direct entry · N/A)';
                strengthsList.appendChild(pill);
            });

            // Top 3 Numbered Next Steps
            sortedByNeed.slice(0, 3).forEach(({ cat, band }, idx) => {
                const li = document.createElement('li');
                li.className = 'classic-step-item';
                li.innerHTML =
                    '<span class="classic-step-num" aria-hidden="true">' + (idx + 1) + '</span>' +
                    '<div class="classic-step-body">' +
                        '<strong>' + cat.title + '</strong>' +
                        '<p>' + cat.feedback[band].nextStep + '</p>' +
                    '</div>';
                nextList.appendChild(li);
            });
        }

        function showStep(stepNumber) {
            state.currentStep = stepNumber;
            if (stepNumber === TOTAL_STEPS) {
                el.card.hidden = true;
                el.stepResults.hidden = false;
                renderResults(state.result);
            } else {
                el.stepResults.hidden = true;
                el.card.hidden = false;
                el.stepIntake.hidden = stepNumber !== 0;
                el.stepCategory.hidden = stepNumber === 0;
                el.submitError.hidden = true;
                updateHeader();
                if (stepNumber >= 1) renderCategoryStep();
            }
            scrollToTop();
        }

        function showIntakeError(message) {
            el.intakeErrorText.textContent = message;
            el.intakeError.hidden = false;
            el.intakeError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        // ---------- Finishing ----------

        const PROFILE_FIELDS = ['full_name', 'email', 'phone', 'company_name', 'website', 'role', 'industry', 'target_markets', 'expansion_plans'];

        async function submitAssessment() {
            state.submitting = true;
            el.btnNext.disabled = true;
            el.btnPrev.disabled = true;
            el.submitError.hidden = true;
            el.btnNextLabel.textContent = T.generating;
            saveDraft(TOTAL_STEPS, { submitAttempted: true });

            const fail = (message) => {
                saveDraft(TOTAL_STEPS, { submitAttempted: true, submitFailed: true });
                el.submitErrorText.textContent = message;
                el.submitError.hidden = false;
            };

            try {
                let response = await postJson(URLS.submit, payload());
                // Expired page token (tab left open): fetch a fresh one and send again, once.
                if (response.status === 419 && await refreshToken()) {
                    response = await postJson(URLS.submit, payload());
                }
                const body = await response.json().catch(() => ({}));

                // Only a confirmed, scored answer from the server counts as success.
                if (response.ok && body.status === 'ok' && body.result) {
                    state.result = body.result;
                    state.bookingUrl = typeof body.booking_url === 'string' ? body.booking_url : null;
                    forgetLocally();
                    showStep(TOTAL_STEPS);
                    // A later retake is a new assessment.
                    state.draftKey = newUuid();
                    return;
                }

                if (response.status === 422 && body.errors) {
                    const fields = Object.keys(body.errors);
                    const first = body.errors[fields[0]];
                    const message = (Array.isArray(first) && first[0]) || T.error_validation;
                    if (fields.some((f) => PROFILE_FIELDS.includes(f.split('.')[0]))) {
                        saveDraft(TOTAL_STEPS, { submitAttempted: true, submitFailed: true });
                        showStep(0);
                        showIntakeError(message);
                        return;
                    }
                    fail(T.error_validation);
                    return;
                }

                fail(response.status === 429 ? T.error_rate : T.error_generic);
            } catch (e) {
                fail(T.error_network);
            } finally {
                state.submitting = false;
                el.btnNext.disabled = false;
                el.btnPrev.disabled = false;
                if (state.currentStep === CATEGORIES.length) el.btnNextLabel.textContent = T.view_results;
            }
        }

        function resetAll() {
            state.draftKey = newUuid();
            state.answers = {};
            state.cat5NA = false;
            state.selectedMarkets = new Set();
            state.intake = emptyIntake();
            state.reachedStep = 0;
            state.result = null;
            state.bookingUrl = null;
            forgetLocally();
            fillIntakeFields();
            renderMarketPills();
            el.intakeError.hidden = true;
        }

        function restoreSavedProgress() {
            const saved = readLocal();
            if (!saved || !saved.intake) return;

            state.draftKey = saved.key;
            state.intake = Object.assign(emptyIntake(), saved.intake);
            state.selectedMarkets = new Set((saved.markets || []).filter((v) => MARKETS.some((m) => m.value === v)));
            state.answers = saved.answers && typeof saved.answers === 'object' ? saved.answers : {};
            state.cat5NA = Boolean(saved.cat5NA);
            state.reachedStep = Number(saved.reached) || 0;
            fillIntakeFields();
            renderMarketPills();

            // Carry on at the step they were on, once the business profile was complete.
            const step = Math.max(0, Math.min(Number(saved.step) || 0, CATEGORIES.length));
            const profileDone = state.intake.fullName && state.intake.email && state.intake.companyName;
            if (step > 0 && profileDone) {
                showStep(step);
                showToast(T.restored);
            }
        }

        // Same rule as the server: "www.site.com" gets https:// added, then it must be a
        // http(s) address with a real domain name and no spaces.
        function isWebsite(value) {
            const candidate = /^[a-z][a-z0-9+.\-]*:/i.test(value) ? value : 'https://' + value;
            if (!/^https?:\/\/[^\s\/?#@]+\.[a-z]{2,}(?::\d+)?(?:[\/?#]\S*)?$/i.test(candidate)) return false;
            try {
                return ['http:', 'https:'].includes(new URL(candidate).protocol);
            } catch (e) {
                return false;
            }
        }

        // ---------- Events ----------

        document.addEventListener('DOMContentLoaded', () => {
            renderMarketPills();
            updateHeader();
            restoreSavedProgress();

            el.intakeForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const intake = readIntakeFields();

                if (!intake.fullName || !intake.email || !intake.companyName) {
                    showIntakeError(T.error_required);
                    return;
                }
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(intake.email)) {
                    showIntakeError(T.error_email);
                    return;
                }
                if (intake.website && !isWebsite(intake.website)) {
                    showIntakeError(T.error_website);
                    return;
                }

                // A different email means a different person (e.g. a shared computer):
                // start a new record instead of overwriting the previous person's answers.
                const previous = String(state.intake.email || '').toLowerCase();
                if (previous && previous !== intake.email.toLowerCase() && state.reachedStep > 0) {
                    state.draftKey = newUuid();
                    state.answers = {};
                    state.cat5NA = false;
                }

                el.intakeError.hidden = true;
                state.intake = intake;
                state.reachedStep = Math.max(state.reachedStep, 1);
                showStep(1);
                rememberLocally();
                saveDraft(2);
            });

            el.cat5NaCheckbox.addEventListener('change', (e) => {
                state.cat5NA = e.target.checked;
                rememberLocally();
                renderCategoryStep();
            });

            el.btnPrev.addEventListener('click', () => {
                if (state.submitting || state.currentStep === 0) return;
                showStep(state.currentStep - 1);
                rememberLocally();
            });

            el.btnNext.addEventListener('click', () => {
                if (state.submitting) return;
                const cat = CATEGORIES[state.currentStep - 1];
                const isSkipped = Boolean(cat.isOptionalNA) && state.cat5NA;

                if (!isSkipped && !cat.questions.every((q) => state.answers[q.id] !== undefined)) {
                    el.assessmentError.hidden = false;
                    return;
                }
                el.assessmentError.hidden = true;

                if (state.currentStep === CATEGORIES.length) {
                    submitAssessment();
                    return;
                }

                const next = state.currentStep + 1;
                state.reachedStep = Math.max(state.reachedStep, next);
                showStep(next);
                rememberLocally();
                saveDraft(next + 1);
            });

            // Leaving mid-category keeps the answers given so far.
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden' && state.currentStep >= 1 && state.currentStep <= CATEGORIES.length && !state.submitting) {
                    saveDraft(state.reachedStep + 1);
                }
            });

            $('btnPrint').addEventListener('click', () => window.print());

            $('btnCopySummary').addEventListener('click', () => {
                const result = state.result;
                if (!result) return;
                const marketLabels = MARKETS.filter((m) => state.selectedMarkets.has(m.value)).map((m) => m.label);
                const lines = [
                    T.summary_title,
                    fmt(T.summary_prepared, { name: state.intake.fullName, company: state.intake.companyName }),
                    fmt(T.summary_markets, { markets: marketLabels.length ? marketLabels.join(', ') : T.not_specified }),
                    '',
                    fmt(T.summary_overall, { score: result.total_score, max: result.max_score, pct: result.percentage, tier: result.tier.name }),
                    ''
                ];
                result.categories.forEach((c) => {
                    lines.push(c.id + '. ' + c.title + ': ' + (c.score === null ? T.na_short : c.score + '/' + c.max));
                });
                const text = lines.join('\n');

                const fallback = () => {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try {
                        document.execCommand('copy');
                        showToast(T.copied);
                    } catch (err) {
                        showToast(T.copy_failed);
                    }
                    document.body.removeChild(ta);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(() => showToast(T.copied)).catch(fallback);
                } else {
                    fallback();
                }
            });

            $('btnRetake').addEventListener('click', () => {
                resetAll();
                showStep(0);
                showToast(T.reset);
            });
        });
    })();
</script>
