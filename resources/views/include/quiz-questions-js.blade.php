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
                el.stepKicker.textContent = 'Executive Diagnostic · ~4 Minutes';
                el.qText.textContent = "LET'S START WITH YOUR BUSINESS";
                el.headerSub.textContent = 'Before we assess your African expansion readiness, tell us a little about your company and your plans.';
            } else if (state.currentStep >= 1 && state.currentStep <= 7) {
                const stepNum = state.currentStep + 1;
                const cat = CATEGORIES[state.currentStep - 1];
                el.qNum.textContent = String(stepNum).padStart(2, '0');
                el.progressBar.style.width = ((stepNum / 8) * 100) + '%';
                el.progressText.textContent = String(stepNum).padStart(2, '0') + ' of 08';
                el.stepKicker.textContent = 'Category ' + cat.id + ' of 7 · 2 Questions';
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

            document.getElementById('resGreeting').textContent = 'Prepared for ' + displayName;
            document.getElementById('resMeta').textContent = displayCompany + ' · Target Market(s): ' + marketsList;
            document.getElementById('resDate').textContent = new Date().toLocaleDateString('en-GB', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            const pctEl = document.getElementById('resPercentage');
            const rawEl = document.getElementById('resRawScore');
            const circle = document.getElementById('gaugeProgress');
            const circumference = 2 * Math.PI * 76;

            pctEl.textContent = percentage + '%';
            rawEl.textContent = totalScore + ' / ' + maxPossible + ' pts';
            circle.setAttribute('stroke', tier.gaugeColor);
            circle.style.strokeDashoffset = circumference;
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    circle.style.strokeDashoffset = circumference - (percentage / 100) * circumference;
                });
            });

            const badgeEl = document.getElementById('resTierBadge');
            badgeEl.textContent = 'Readiness Tier';
            badgeEl.className = 'scorecard-tier-badge scorecard-tier-badge--' + tier.id;
            document.getElementById('resTierRange').textContent = tier.rangeLabel;
            document.getElementById('resTierTitle').textContent = tier.name;
            document.getElementById('resTierSummary').textContent = tier.summary;
            document.getElementById('resTierFocus').textContent = tier.focus;
            document.getElementById('resCtaLabel').textContent = tier.cta;
            document.getElementById('resCtaLink').setAttribute('href', CONTACT_URL);

            const applicable = catResults.filter((r) => r.score !== null);
            const lowestCat = applicable.reduce((min, cur) => (cur.score < min.score ? cur : min), applicable[0]);
            document.getElementById('riskCategoryName').textContent = lowestCat.cat.title + ' (' + lowestCat.score + ' / 6 pts)';
            document.getElementById('riskHeadline').textContent = lowestCat.cat.feedback[lowestCat.band].headline;

            const barContainer = document.getElementById('barChartContainer');
            barContainer.innerHTML = '';
            catResults.forEach(({ cat, score, band }) => {
                const widthPct = score === null ? 100 : (score / 6) * 100;
                const scoreLabel = score === null ? 'N/A' : score + ' / 6';
                const row = document.createElement('div');
                row.className = 'scorecard-bar-row';
                row.innerHTML =
                    '<div class="scorecard-bar-labels">' +
                        '<span>' + cat.id + '. ' + cat.title + '</span>' +
                        '<strong>' + scoreLabel + '</strong>' +
                    '</div>' +
                    '<div class="scorecard-bar-track">' +
                        '<div class="bar-fill scorecard-bar-fill scorecard-bar-fill--' + band + '" style="width: 0%;" data-target="' + widthPct + '%"></div>' +
                    '</div>';
                barContainer.appendChild(row);
            });

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    barContainer.querySelectorAll('.bar-fill').forEach((bar) => {
                        bar.style.width = bar.getAttribute('data-target');
                    });
                });
            });

            const cardsContainer = document.getElementById('feedbackCardsContainer');
            cardsContainer.innerHTML = '';
            catResults.forEach(({ cat, score, band }) => {
                const fb = cat.feedback[band];
                let badgeText = 'Not Applicable';
                if (band === 'red') badgeText = 'Priority Gap · ' + score + '/6';
                else if (band === 'amber') badgeText = 'Needs Strengthening · ' + score + '/6';
                else if (band === 'green') badgeText = 'Strong Foundation · ' + score + '/6';

                const card = document.createElement('article');
                card.className = 'scorecard-fb-card scorecard-fb-card--' + band + ' print-break-inside';
                card.innerHTML =
                    '<div class="scorecard-fb-head">' +
                        '<h4>' + cat.id + '. ' + cat.title + '</h4>' +
                        '<span class="scorecard-fb-badge scorecard-fb-badge--' + band + '">' + badgeText + '</span>' +
                    '</div>' +
                    '<div class="scorecard-fb-headline">' + fb.headline + '</div>' +
                    '<p class="scorecard-fb-text">' + fb.feedback + '</p>' +
                    '<div class="scorecard-fb-next">' +
                        '<span>Recommended Next Step</span>' +
                        '<p>' + fb.nextStep + '</p>' +
                    '</div>';
                cardsContainer.appendChild(card);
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
