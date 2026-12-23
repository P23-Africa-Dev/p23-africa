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
            btnIntakeNext: $('btnIntakeNext'),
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
                if (el.stepKicker) el.stepKicker.textContent = T.intro_kicker;
                el.qText.textContent = T.intro_title;
                el.headerSub.textContent = T.intro_sub;
                return;
            }

            const cat = CATEGORIES[state.currentStep - 1];
            if (!cat) return;
            if (el.stepKicker) {
                el.stepKicker.textContent = fmt(T.category_kicker, { id: cat.id, total: CATEGORIES.length });
            }
            el.qText.textContent = String(cat.title || '').toUpperCase();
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
            if (!result || !result.tier) return;

            const displayName = (state.intake.fullName || '').trim() || T.default_name;
            const displayCompany = (state.intake.companyName || '').trim() || T.default_company;
            const marketLabels = MARKETS.filter((m) => state.selectedMarkets.has(m.value)).map((m) => m.label);
            const marketsText = marketLabels.length ? marketLabels.join(', ') : T.african_markets;

            const tier = result.tier;
            const categories = Array.isArray(result.categories) ? result.categories : [];

            $('resEyebrow').textContent = T.readiness_tier;
            $('resTierTitle').textContent = String(tier.name || '').toUpperCase();
            $('resMeta').textContent = fmt(T.prepared_for, { name: displayName }) +
                ' (' + displayCompany + ') · ' +
                fmt(T.target_markets, { markets: marketsText });
            $('resTierSummary').textContent = tier.summary || '';
            $('resTierFocus').textContent = tier.focus || '';
            $('resCtaLabel').textContent = tier.cta || '';
            // Their own pre-filled booking page; the localized contact form only if the assessment was not saved.
            $('resCtaLink').setAttribute('href', state.bookingUrl || URLS.contact);
            $('resPercentage').textContent = result.percentage + '%';
            $('resRawScore').textContent = fmt(T.points, { score: result.total_score, max: result.max_score });

            // Classic P23 Chart Palette matching result-a / result-b / result-c
            const sliceColors = ['#591044', '#118f73', '#b2ee02', '#fcdd0a', '#0a3d43', '#1ed2aa', '#283749'];
            const metricThemes = [
                { bg: 'purple-bg', fill: 'purple', item: 'purple' },
                { bg: 'green-bg', fill: 'green', item: 'green' },
                { bg: 'yellow-bg', fill: 'yellow', item: 'yellow' }
            ];

            // Build Dynamic Donut Chart (SVG) + Classic Legend
            const donutSvg = $('classicDonutSvg');
            const legendEl = $('classicChartLegend');
            donutSvg.innerHTML = '';
            legendEl.innerHTML = '';

            const radius = 84;
            const circumference = 2 * Math.PI * radius;
            const applicable = categories.filter((c) => c.score !== null);
            const sumForSlices = applicable.reduce((acc, c) => acc + Math.max(c.score, 0.5), 0) || 1;

            const track = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            track.setAttribute('cx', '120');
            track.setAttribute('cy', '120');
            track.setAttribute('r', String(radius));
            track.setAttribute('fill', 'none');
            track.setAttribute('stroke', '#e8efee');
            track.setAttribute('stroke-width', '26');
            donutSvg.appendChild(track);

            let offsetAcc = 0;
            const legendWrap = make('div', 'legend d-flex gap-2 flex-column');

            categories.forEach((item, idx) => {
                const max = item.max || 6;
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

                const li = make('li');
                const box = make('div', 'color-box');
                box.style.backgroundColor = color;
                const span = make('span', '', item.title + ' ');
                const pctText = item.score === null ? T.na_short : Math.round((item.score / max) * 100) + '%';
                span.appendChild(make('strong', '', '(' + pctText + ')'));
                li.appendChild(box);
                li.appendChild(span);
                legendWrap.appendChild(li);
            });
            legendEl.appendChild(legendWrap);

            // Build Classic Animated Metric Bars (Right Column Top)
            const metricsEl = $('classicMetricsSection');
            metricsEl.innerHTML = '';
            categories.forEach((item, idx) => {
                const max = item.max || 6;
                const theme = metricThemes[idx % metricThemes.length];
                const pct = item.score === null ? 0 : Math.round((item.score / max) * 100);
                const labelVal = item.score === null ? T.na_short : pct + '%';

                const metricDiv = make('div', 'metric');
                const barWrap = make('div', 'progress-bar-container ' + theme.bg + ' mb-2');
                const barFill = make('div', 'progress-fill ' + theme.fill);
                barFill.setAttribute('data-width', pct + '%');
                barFill.style.width = '0%';
                barWrap.appendChild(barFill);

                const itemRow = make('div', 'metric-item ' + theme.item);
                itemRow.appendChild(make('div', 'color-box'));
                const p = make('p', '', item.title + ' ');
                p.appendChild(make('span', '', labelVal));
                itemRow.appendChild(p);

                metricDiv.appendChild(barWrap);
                metricDiv.appendChild(itemRow);
                metricsEl.appendChild(metricDiv);
            });

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    metricsEl.querySelectorAll('.progress-fill').forEach((fill) => {
                        fill.style.width = fill.getAttribute('data-width');
                    });
                });
            });

            // Build Executive Scannable Brief (Right Panel)
            const risksList = $('classicRisksList');
            const strengthsBlock = $('classicStrengthsBlock');
            const strengthsList = $('classicStrengthsList');
            const gapsBlock = $('classicGapsBlock');
            const nextList = $('classicNextStepsList');

            risksList.innerHTML = '';
            strengthsList.innerHTML = '';
            nextList.innerHTML = '';

            const sortedByNeed = applicable.slice().sort((a, b) => a.score - b.score);
            const lowestCat = result.lowest_category || sortedByNeed[0] || null;

            if (lowestCat) {
                const lowestMax = lowestCat.max || 6;
                if (result.priority_gap) {
                    $('classicTopRiskTag').textContent = T.risk_kicker;
                    $('classicTopRiskScore').textContent = lowestCat.score + ' / ' + lowestMax;
                    $('classicTopRiskTitle').textContent = lowestCat.title;
                    $('classicTopRiskDesc').textContent = lowestCat.headline || '';
                } else {
                    $('classicTopRiskTag').textContent = T.no_gap_kicker;
                    $('classicTopRiskScore').textContent = lowestCat.score + ' / ' + lowestMax;
                    $('classicTopRiskTitle').textContent = lowestCat.title;
                    $('classicTopRiskDesc').textContent = fmt(T.no_gap_text, { title: lowestCat.title });
                }
            }

            // Priority gaps (red/amber, excluding #1 already spotlighted above)
            const otherGaps = sortedByNeed.filter((c) => c.band !== 'green' && (!lowestCat || c.id !== lowestCat.id));
            gapsBlock.hidden = otherGaps.length === 0;
            otherGaps.forEach((c) => {
                const row = make('div', 'classic-gap-row');
                const top = make('div', 'classic-gap-row__top');
                top.appendChild(make('span', 'classic-gap-row__name', c.title));
                top.appendChild(make('span', 'classic-gap-row__pill classic-gap-row__pill--' + c.band, c.score + ' / ' + (c.max || 6)));
                row.appendChild(top);
                row.appendChild(make('p', 'classic-gap-row__headline', c.headline || ''));
                risksList.appendChild(row);
            });

            // Strong foundations (green) + N/A note
            const strengths = categories.filter((c) => c.score !== null && c.band === 'green');
            const naItems = categories.filter((c) => c.score === null);
            strengthsBlock.hidden = strengths.length === 0 && naItems.length === 0;
            strengths.forEach((c) => {
                strengthsList.appendChild(make('span', 'classic-strength-pill', '✓ ' + c.title + ' (' + c.score + '/' + (c.max || 6) + ')'));
            });
            naItems.forEach((c) => {
                strengthsList.appendChild(make('span', 'classic-strength-pill classic-strength-pill--na', c.title + ' (' + T.direct_entry_na + ')'));
            });

            // Top 3 Numbered Next Steps
            sortedByNeed.slice(0, 3).forEach((c, idx) => {
                const li = make('li', 'classic-step-item');
                const num = make('span', 'classic-step-num', String(idx + 1));
                num.setAttribute('aria-hidden', 'true');
                const body = make('div', 'classic-step-body');
                body.appendChild(make('strong', '', c.title));
                body.appendChild(make('p', '', c.nextStep || ''));
                li.appendChild(num);
                li.appendChild(body);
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

        function handleIntakeNext(e) {
            if (e) e.preventDefault();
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
        }

        // ---------- Events ----------

        document.addEventListener('DOMContentLoaded', () => {
            renderMarketPills();
            updateHeader();
            restoreSavedProgress();

            el.intakeForm.addEventListener('submit', handleIntakeNext);
            if (el.btnIntakeNext) {
                el.btnIntakeNext.addEventListener('click', handleIntakeNext);
            }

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
