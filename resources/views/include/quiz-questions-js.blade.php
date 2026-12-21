@php
    $assessmentConfig = config('quiz_assessment');
@endphp
<script>
    (function () {
        const CONFIG = @json($assessmentConfig);
        const MARKETS = CONFIG.markets || [];
        const SCORE_OPTIONS = CONFIG.score_options || [];
        const CATEGORIES = CONFIG.categories || [];
        const TIERS = CONFIG.tiers || [];
        const SUBMIT_URL = @json(url('/submit-challenge'));
        const CONTACT_URL = @json(locale_route('contact'));

        const state = {
            currentStep: 0, // 0 = Intake, 1..7 = Categories, 8 = Results
            selectedMarkets: new Set(),
            intake: {
                fullName: '',
                email: '',
                phone: '',
                companyName: '',
                website: '',
                role: '',
                industry: '',
                plans: ''
            },
            answers: {},
            cat5NA: false,
            submitting: false
        };

        const el = {
            card: document.getElementById('assessmentCard'),
            stepIntake: document.getElementById('stepIntake'),
            stepCategory: document.getElementById('stepCategory'),
            stepResults: document.getElementById('stepResults'),
            qNum: document.getElementById('questionNumber'),
            progressBar: document.getElementById('progressBar'),
            progressText: document.getElementById('progressText'),
            stepKicker: document.getElementById('stepKicker'),
            qText: document.getElementById('questionText'),
            headerSub: document.getElementById('headerSubtitle'),
            marketsGrid: document.getElementById('marketsGrid'),
            intakeForm: document.getElementById('intakeForm'),
            intakeError: document.getElementById('intakeError'),
            intakeErrorText: document.getElementById('intakeErrorText'),
            cat5NaWrapper: document.getElementById('cat5NaWrapper'),
            cat5NaCheckbox: document.getElementById('cat5NaCheckbox'),
            questionsContainer: document.getElementById('questionsContainer'),
            assessmentError: document.getElementById('assessmentError'),
            btnPrev: document.getElementById('btnPrev'),
            btnNext: document.getElementById('btnNext'),
            btnNextLabel: document.getElementById('btnNextLabel'),
            toast: document.getElementById('quizToast'),
            toastMsg: document.getElementById('quizToastMsg')
        };

        let toastTimer = null;

        function showToast(msg) {
            if (!el.toast || !el.toastMsg) return;
            el.toastMsg.textContent = msg;
            el.toast.hidden = false;
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => { el.toast.hidden = true; }, 3200);
        }

        function scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function renderMarketPills() {
            el.marketsGrid.innerHTML = '';
            MARKETS.forEach((market) => {
                const selected = state.selectedMarkets.has(market);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'market-pill' + (selected ? ' is-selected' : '');
                btn.setAttribute('aria-pressed', selected ? 'true' : 'false');
                btn.textContent = selected ? '✓ ' + market : market;
                btn.addEventListener('click', () => {
                    if (state.selectedMarkets.has(market)) {
                        state.selectedMarkets.delete(market);
                    } else {
                        state.selectedMarkets.add(market);
                    }
                    renderMarketPills();
                });
                el.marketsGrid.appendChild(btn);
            });
        }

        function updateHeader() {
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
        }

        function renderCategoryStep() {
            const cat = CATEGORIES[state.currentStep - 1];
            const isOptional = Boolean(cat.isOptionalNA);
            el.cat5NaWrapper.hidden = !isOptional;
            if (isOptional) {
                el.cat5NaCheckbox.checked = state.cat5NA;
            }

            const isDisabled = isOptional && state.cat5NA;
            el.assessmentError.hidden = true;
            el.questionsContainer.innerHTML = '';

            cat.questions.forEach((q) => {
                const selectedVal = state.answers[q.id];
                const block = document.createElement('div');
                block.className = 'assessment-q-block' + (isDisabled ? ' is-disabled' : '');

                const title = document.createElement('h3');
                title.className = 'assessment-q-title';
                title.textContent = q.text;
                block.appendChild(title);

                const grid = document.createElement('div');
                grid.className = 'assessment-options-grid';

                SCORE_OPTIONS.forEach((opt) => {
                    const isActive = selectedVal === opt.value;
                    const card = document.createElement('button');
                    card.type = 'button';
                    card.className = 'answer-item assessment-option-card' + (isActive ? ' selected' : '');
                    card.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    card.innerHTML =
                        '<span class="answer-letter assessment-score-badge">' + opt.value + '</span>' +
                        '<span class="assessment-option-copy">' +
                            '<span class="assessment-option-label">' + opt.label + '</span>' +
                            '<span class="assessment-option-desc">' + opt.desc + '</span>' +
                        '</span>';

                    card.addEventListener('click', () => {
                        state.answers[q.id] = opt.value;
                        renderCategoryStep();
                    });
                    grid.appendChild(card);
                });

                block.appendChild(grid);
                el.questionsContainer.appendChild(block);
            });

            el.btnNextLabel.textContent = state.currentStep === 7 ? 'View My Results' : 'Next Category';
        }

        function getCategoryScore(cat) {
            if (cat.isOptionalNA && state.cat5NA) return null;
            return cat.questions.reduce((sum, q) => sum + (Number(state.answers[q.id]) || 0), 0);
        }

        function getBandForScore(score) {
            if (score === null) return 'na';
            if (score <= 2) return 'red';
            if (score <= 4) return 'amber';
            return 'green';
        }

        function getTierForPercentage(pct) {
            if (pct <= 33) return TIERS[0];
            if (pct <= 60) return TIERS[1];
            if (pct <= 81) return TIERS[2];
            return TIERS[3];
        }

        function renderResults() {
            let totalScore = 0;
            const maxPossible = state.cat5NA ? 36 : 42;
            const catResults = CATEGORIES.map((cat) => {
                const score = getCategoryScore(cat);
                if (score !== null) totalScore += score;
                const band = getBandForScore(score);
                return { cat, score, band };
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

        async function persistSubmission() {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const payload = {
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

            try {
                await fetch(SUBMIT_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify(payload)
                });
            } catch (err) {
                console.error('Quiz submission persistence error:', err);
            }
        }

        function showStep(stepNumber) {
            state.currentStep = stepNumber;
            if (stepNumber === 8) {
                el.card.hidden = true;
                el.stepResults.hidden = false;
                renderResults();
            } else {
                el.stepResults.hidden = true;
                el.card.hidden = false;
                el.stepIntake.hidden = stepNumber !== 0;
                el.stepCategory.hidden = stepNumber === 0;
                updateHeader();
                if (stepNumber >= 1 && stepNumber <= 7) {
                    renderCategoryStep();
                }
            }
            scrollToTop();
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderMarketPills();
            updateHeader();

            el.intakeForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const fullName = document.getElementById('fullName').value.trim();
                const email = document.getElementById('email').value.trim();
                const companyName = document.getElementById('companyName').value.trim();

                if (!fullName || !email || !companyName) {
                    el.intakeErrorText.textContent = 'Please fill in your Full name, Work email, and Company name to continue.';
                    el.intakeError.hidden = false;
                    el.intakeError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    el.intakeErrorText.textContent = 'Please enter a valid work email address.';
                    el.intakeError.hidden = false;
                    return;
                }

                el.intakeError.hidden = true;
                state.intake = {
                    fullName,
                    email,
                    phone: document.getElementById('phone').value.trim(),
                    companyName,
                    website: document.getElementById('website').value.trim(),
                    role: document.getElementById('role').value.trim(),
                    industry: document.getElementById('industry').value.trim(),
                    plans: document.getElementById('plans').value.trim()
                };
                showStep(1);
            });

            el.cat5NaCheckbox.addEventListener('change', (e) => {
                state.cat5NA = e.target.checked;
                renderCategoryStep();
            });

            el.btnPrev.addEventListener('click', () => {
                if (state.currentStep > 0) {
                    showStep(state.currentStep - 1);
                }
            });

            el.btnNext.addEventListener('click', async () => {
                if (state.submitting) return;
                const cat = CATEGORIES[state.currentStep - 1];
                const isSkipped = Boolean(cat.isOptionalNA) && state.cat5NA;

                if (!isSkipped) {
                    const allAnswered = cat.questions.every((q) => state.answers[q.id] !== undefined);
                    if (!allAnswered) {
                        el.assessmentError.hidden = false;
                        return;
                    }
                }
                el.assessmentError.hidden = true;

                if (state.currentStep === 7) {
                    state.submitting = true;
                    el.btnNext.disabled = true;
                    el.btnNextLabel.textContent = 'Generating Scorecard...';
                    await persistSubmission();
                    state.submitting = false;
                    el.btnNext.disabled = false;
                    showStep(8);
                } else {
                    showStep(state.currentStep + 1);
                }
            });

            document.getElementById('btnPrint').addEventListener('click', () => {
                window.print();
            });

            document.getElementById('btnCopySummary').addEventListener('click', () => {
                let total = 0;
                const max = state.cat5NA ? 36 : 42;
                const lines = [
                    'African Market Entry Readiness Assessment',
                    'Prepared for: ' + state.intake.fullName + ' (' + state.intake.companyName + ')',
                    'Target Markets: ' + (state.selectedMarkets.size ? Array.from(state.selectedMarkets).join(', ') : 'Not specified'),
                    ''
                ];
                CATEGORIES.forEach((cat) => {
                    const score = getCategoryScore(cat);
                    if (score !== null) total += score;
                    lines.push(cat.id + '. ' + cat.title + ': ' + (score === null ? 'N/A' : score + '/6'));
                });
                const pct = Math.round((total / max) * 100);
                const tier = getTierForPercentage(pct);
                lines.splice(3, 0, 'Overall Score: ' + total + '/' + max + ' (' + pct + '%) - ' + tier.name, '');

                const text = lines.join('\n');
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text)
                        .then(() => showToast('Results summary copied to clipboard!'))
                        .catch(() => showToast('Could not copy automatically. Use Print / Save as PDF.'));
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try {
                        document.execCommand('copy');
                        showToast('Results summary copied to clipboard!');
                    } catch (err) {
                        showToast('Could not copy automatically. Use Print / Save as PDF.');
                    }
                    document.body.removeChild(ta);
                }
            });

            document.getElementById('btnRetake').addEventListener('click', () => {
                state.answers = {};
                state.cat5NA = false;
                showStep(0);
                showToast('Assessment reset. Ready to start again.');
            });
        });
    })();
</script>
