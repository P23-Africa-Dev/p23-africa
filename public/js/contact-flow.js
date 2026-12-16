(() => {
    const form = document.getElementById('contactFlow');
    if (!form) return;
    const steps = [...form.querySelectorAll('.cf-step')];
    const back = document.getElementById('cfBack');
    const next = document.getElementById('cfNext');
    const status = document.getElementById('cfStatus');
    const titles = ['Business Overview', 'What Do You Need', 'Readiness and Budget'];
    const descriptions = [
        'First, let’s get to know you and your business so we can better understand how to support you.',
        'Tell us where your business wants to go and what challenges you need help solving',
        ''
    ];
    let current = 0;
    let submitting = false;
    const flowId = (window.crypto && typeof window.crypto.randomUUID === 'function')
        ? window.crypto.randomUUID()
        : `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`;
    const sentFunnelEvents = new Set();
    const csrfToken = () => form.querySelector('input[name="_token"]')?.value || '';
    // Progress saving: each slide's answers are stored when the visitor moves past it.
    // The same draft continues after a reload; it is cleared once the form is sent.
    const DRAFT_STORAGE = 'p23ContactDraftKey';
    const newUuid = () => {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') return window.crypto.randomUUID();
        const bytes = window.crypto && window.crypto.getRandomValues ? window.crypto.getRandomValues(new Uint8Array(16)) : Uint8Array.from({ length: 16 }, () => Math.floor(Math.random() * 256));
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        const hex = [...bytes].map(b => b.toString(16).padStart(2, '0')).join('');
        return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
    };
    let draftKey = (() => {
        try {
            let key = localStorage.getItem(DRAFT_STORAGE);
            if (!key || !/^[0-9a-f-]{36}$/i.test(key)) {
                key = newUuid();
                localStorage.setItem(DRAFT_STORAGE, key);
            }
            return key;
        } catch {
            return newUuid();
        }
    })();
    // A copy of the saved answers stays in this browser so they can be refilled on return.
    const ANSWERS_STORAGE = 'p23ContactDraftAnswers';
    const ANSWERS_MAX_AGE = 30 * 24 * 60 * 60 * 1000;
    const SAVED_FIELDS = {
        1: ['name', 'country_code', 'phone', 'company_name', 'email', 'company_website', 'role', 'industry'],
        2: ['selected_services[]', 'message', 'expansion_markets[]', 'referral_source', 'referral_other'],
        3: ['start_timeline', 'budget_range', 'additional_notes']
    };
    const rememberAnswers = lastSlide => {
        try {
            const data = new FormData(form);
            const values = {};
            for (let slide = 1; slide <= lastSlide; slide++) {
                SAVED_FIELDS[slide].forEach(name => {
                    values[name] = name.endsWith('[]') ? data.getAll(name) : (data.get(name) ?? '');
                });
            }
            localStorage.setItem(ANSWERS_STORAGE, JSON.stringify({ savedAt: Date.now(), values }));
        } catch { /* storage blocked or full */ }
    };
    const forgetDraft = () => {
        try {
            localStorage.removeItem(DRAFT_STORAGE);
            localStorage.removeItem(ANSWERS_STORAGE);
        } catch { /* storage blocked */ }
    };
    // A different email on slide 1 means a different person (e.g. a shared computer):
    // start a new record instead of overwriting the previous person's answers.
    const ensureOwnDraft = () => {
        try {
            const stored = JSON.parse(localStorage.getItem(ANSWERS_STORAGE) || 'null');
            const previous = String(stored?.values?.email || '').trim().toLowerCase();
            const current = String(form.elements.namedItem('email')?.value || '').trim().toLowerCase();
            if (previous && current && previous !== current) {
                draftKey = newUuid();
                localStorage.setItem(DRAFT_STORAGE, draftKey);
                localStorage.removeItem(ANSWERS_STORAGE);
            }
        } catch { /* storage blocked */ }
    };
    const saveDraft = (reachedStep, flags = {}) => {
        const url = form.dataset.draftUrl;
        if (!url) return;
        try {
            ensureOwnDraft();
            const data = new FormData(form);
            data.set('_token', csrfToken());
            data.set('draft_key', draftKey);
            data.set('flow_id', flowId);
            data.set('reached_step', String(reachedStep));
            if (flags.sendAttempted) data.set('send_attempted', '1');
            if (flags.sendFailed !== undefined) data.set('send_failed', flags.sendFailed ? '1' : '0');
            rememberAnswers(flags.sendAttempted ? 3 : Math.min(2, reachedStep - 1));
            fetch(url, {
                method: 'POST',
                body: data,
                keepalive: true,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).catch(() => {});
        } catch {
            // Saving progress must never break the form.
        }
    };
    // Step-by-step funnel: fire-and-forget, never blocks the form.
    const funnel = (event, detail = '', once = true) => {
        const url = form.dataset.funnelUrl;
        if (!url || (once && sentFunnelEvents.has(event))) return;
        sentFunnelEvents.add(event);
        try {
            const data = new FormData();
            data.append('_token', csrfToken());
            data.append('flow_id', flowId);
            data.append('event', event);
            if (detail) data.append('detail', String(detail).slice(0, 50));
            if (navigator.sendBeacon) {
                navigator.sendBeacon(url, data);
            } else {
                fetch(url, { method: 'POST', body: data, keepalive: true, headers: { Accept: 'application/json' } }).catch(() => {});
            }
        } catch {
            // Analytics must never break the form.
        }
    };
    const showStep = (index, focus = true) => {
        current = index;
        steps.forEach((step, i) => { step.hidden = i !== index; });
        form.dataset.currentStep = String(index + 1);
        document.getElementById('cfTitle').textContent = titles[index];
        const description = document.getElementById('cfDescription');
        description.textContent = descriptions[index];
        description.hidden = !descriptions[index];
        const number = String(index + 1).padStart(2, '0');
        document.getElementById('cfStepNumber').textContent = number;
        document.getElementById('cfStepCount').textContent = `${number} of 03`;
        const ring = document.getElementById('cfRing');
        ring.src = `${ring.dataset.ringBase}/ring-${index + 1}.svg`;
        document.getElementById('cfProgress').setAttribute('aria-valuenow', String(index + 1));
        document.querySelector('#cfProgress > span').style.width = ['37.6%', '63.7%', '100%'][index];
        back.disabled = index === 0;
        requestAnimationFrame(() => { if (placeholderFields) fitPlaceholders(); });
        if (index === 1) funnel('step_2');
        if (index === 2) funnel('step_3');
        next.setAttribute('aria-label', index === 2 ? 'Send enquiry' : 'Next step');
        document.getElementById('cfSubmitLabel').hidden = index !== 2;
        if (focus) {
            document.getElementById('cfTitle').focus({ preventScroll: true });
            form.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'start' });
        }
    };
    const errorKey = name => {
        const base = (name || '').replace('[]', '').split('.')[0];
        if (base === 'referral_other') return 'referral_source';
        if (base === 'country_code') return 'phone';
        return base;
    };
    const error = (name, message) => {
        const element = document.getElementById(`error-${errorKey(name)}`);
        if (element) element.textContent = message;
    };
    const clearErrors = () => {
        form.querySelectorAll('.cf-error').forEach(e => { e.textContent = ''; });
        form.querySelectorAll('[aria-invalid]').forEach(e => e.removeAttribute('aria-invalid'));
        if (status) status.hidden = true;
    };
    const markets = document.getElementById('cfMarkets');
    const marketInput = document.getElementById('cfMarket');
    const addMarket = () => {
        const value = marketInput.value.trim();
        if (!value) return;
        const existing = [...markets.querySelectorAll('input')].map(input => input.value.toLowerCase());
        if (existing.includes(value.toLowerCase())) {
            marketInput.value = '';
            marketInput.removeAttribute('aria-invalid');
            error('expansion_markets', '');
            return;
        }
        if (existing.length >= 10) { error('expansion_markets', 'Please choose up to 10 markets.'); return; }
        const item = document.createElement('li');
        const text = document.createElement('span');
        text.textContent = value;
        const input = document.createElement('input');
        input.type = 'hidden'; input.name = 'expansion_markets[]'; input.value = value;
        const remove = document.createElement('button');
        remove.type = 'button'; remove.textContent = '×'; remove.setAttribute('aria-label', `Remove ${value}`);
        item.append(text, input, remove); markets.append(item);
        marketInput.value = '';
        marketInput.removeAttribute('aria-invalid');
        error('expansion_markets', '');
    };
    document.getElementById('cfAddMarket').addEventListener('click', addMarket);
    marketInput.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); addMarket(); } });
    markets.addEventListener('click', e => { const button = e.target.closest('button'); if (button) button.closest('li').remove(); });
    const country = document.getElementById('cfCountry');
    const phoneInput = document.getElementById('cfPhone');
    const updateCountry = () => {
        const selected = country.selectedOptions[0] || country.options[country.selectedIndex];
        if (!selected) return;
        document.getElementById('cfDialCode').textContent = country.value;
        requestAnimationFrame(() => fitDialCode());
        const code = (selected.dataset.flag || 'gb').toLowerCase();
        const flagImg = document.getElementById('cfFlagImage');
        const emoji = document.getElementById('cfFlagEmoji');
        const base = flagImg?.dataset.base || '/images/contact';
        if (code === 'gb') {
            flagImg.src = `${base}/flag-gb.svg`;
            flagImg.hidden = false;
            emoji.hidden = true;
        } else if (code === 'za') {
            flagImg.src = `${base}/flag-za.png`;
            flagImg.hidden = false;
            emoji.hidden = true;
        } else {
            flagImg.hidden = true;
            emoji.hidden = false;
            emoji.textContent = [...code.toUpperCase()].map(c => String.fromCodePoint(127397 + c.charCodeAt(0))).join('');
        }
    };
    const normalizeAutofilledPhone = () => {
        if (!phoneInput) return;
        const raw = phoneInput.value.trim();
        if (!raw) return;
        if (raw.startsWith('+')) {
            const options = [...country.options].sort((a, b) => b.value.length - a.value.length);
            const match = options.find(opt => raw.startsWith(opt.value));
            if (match) {
                country.value = match.value;
                updateCountry();
                const stripped = raw.slice(match.value.length).replace(/^[\s\-()]+/, '');
                if (stripped) phoneInput.value = stripped;
            }
        }
    };
    country.addEventListener('change', updateCountry);
    country.addEventListener('input', updateCountry);
    if (phoneInput) {
        phoneInput.addEventListener('change', normalizeAutofilledPhone);
        phoneInput.addEventListener('input', normalizeAutofilledPhone);
    }
    updateCountry();
    const referralOther = document.getElementById('cfReferralOther');
    const updateReferral = () => {
        if (!referralOther) return;
        const isOther = form.querySelector('[name="referral_source"]:checked')?.value === 'Other';
        referralOther.required = isOther;
        if (!isOther) {
            referralOther.removeAttribute('aria-invalid');
        }
        error('referral_source', '');
    };
    form.querySelectorAll('[name="referral_source"]').forEach(input => input.addEventListener('change', updateReferral));
    if (referralOther) {
        referralOther.addEventListener('input', () => {
            if (referralOther.value.trim()) {
                const otherRadio = form.querySelector('[name="referral_source"][value="Other"]');
                if (otherRadio && !otherRadio.checked) {
                    otherRadio.checked = true;
                    updateReferral();
                }
            }
        });
    }
    updateReferral();
    const getValidationMessage = input => {
        if (input.name === 'name' && input.validity.valueMissing) return 'Please enter your full name.';
        if (input.name === 'phone') {
            if (input.validity.valueMissing) return 'Please enter your phone number.';
            if (input.validity.patternMismatch) return 'Please enter a valid phone number (5 to 20 digits).';
        }
        if (input.name === 'company_name' && input.validity.valueMissing) return 'Please enter your company or brand name.';
        if (input.name === 'role' && input.validity.valueMissing) return 'Please enter your role in the company.';
        if (input.name === 'email') {
            if (input.validity.valueMissing) return 'Please enter your email address.';
            if (input.validity.typeMismatch) return 'Please enter a valid email address.';
        }
        if (input.name === 'industry') return 'Please select your industry.';
        if (input.name === 'company_website' && input.validity.valueMissing) return 'Please enter your company website or LinkedIn page.';
        if (input.name === 'business_description' && input.validity.valueMissing) return 'Please briefly describe what your business does.';
        if (input.name === 'message' && input.validity.valueMissing) return 'Please briefly describe what you want to accomplish.';
        if (input.name === 'referral_source') return 'Please select how you heard about us.';
        if (input.name === 'referral_other') return 'Please specify how you heard about us.';
        if (input.name === 'start_timeline') return 'Please select when you are looking to get started.';
        if (input.name === 'budget_range' && (input.validity.badInput || input.validity.rangeUnderflow || input.validity.valueMissing)) {
            return 'Please enter a valid budget amount.';
        }
        return input.validationMessage;
    };
    const validateStep = index => {
        const step = steps[index];
        let firstInvalid = null;
        const markInvalid = (element, fieldName, message) => {
            if (element) element.setAttribute('aria-invalid', 'true');
            error(fieldName, message);
            if (!firstInvalid && element) firstInvalid = element;
        };
        if (index === 1) {
            addMarket();
            const serviceCheckbox = step.querySelector('[name="selected_services[]"], [name="selected_goals[]"]');
            const serviceGroupName = serviceCheckbox?.name.replace('[]', '') || 'selected_services';
            if (serviceCheckbox && !step.querySelector(`[name="${serviceCheckbox.name}"]:checked`)) {
                error(serviceGroupName, 'Please select at least one service.');
                if (!firstInvalid) firstInvalid = serviceCheckbox;
            }
        }
        const seenRadioGroups = new Set();
        for (const input of step.querySelectorAll('input, select, textarea')) {
            if (input.type === 'hidden' || input.disabled || input === marketInput) continue;
            if (input.type === 'radio') {
                if (seenRadioGroups.has(input.name)) continue;
                seenRadioGroups.add(input.name);
            }
            if (!input.checkValidity()) {
                markInvalid(input, input.name, getValidationMessage(input));
            }
        }
        if (firstInvalid) {
            firstInvalid.focus();
            if (typeof firstInvalid.reportValidity === 'function' && firstInvalid !== marketInput && firstInvalid.type !== 'checkbox') {
                firstInvalid.reportValidity();
            }
            return false;
        }
        return true;
    };
    const resolveBudgetOutcome = budgetValue => {
        // A blank budget means "not sure yet": route to a discovery call.
        if (budgetValue === undefined || budgetValue === null || String(budgetValue).trim() === '') {
            return { route: 'discovery', url: form.dataset.discoveryUrl || '/contact/discovery-call' };
        }
        const budget = Number(budgetValue);
        if (budget < 1500) {
            return { route: 'resources', url: form.dataset.resourceUrl || '/resource-hub' };
        }
        if (budget <= 2500) {
            return { route: 'consultation', url: form.dataset.consultationUrl || '/contact/consultation/schedule' };
        }
        return { route: 'discovery', url: form.dataset.discoveryUrl || '/contact/discovery-call' };
    };
    back.addEventListener('click', () => { if (!submitting && current > 0) { clearErrors(); showStep(current - 1); } });
    const handleFieldChange = e => {
        if (e.target === marketInput) {
            marketInput.removeAttribute('aria-invalid');
            error('expansion_markets', '');
            return;
        }
        e.target.removeAttribute('aria-invalid');
        if (e.target.name) {
            error(e.target.name, '');
        }
    };
    form.addEventListener('input', handleFieldChange);
    form.addEventListener('change', handleFieldChange);
    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (submitting) return;
        clearErrors();
        if (!validateStep(current)) return;
        if (current < steps.length - 1) {
            saveDraft(current + 2);
            showStep(current + 1);
            return;
        }
        for (let i = 0; i < steps.length; i++) {
            if (!validateStep(i)) {
                showStep(i);
                return;
            }
        }
        const budgetInput = document.getElementById('cfBudget');
        const fallbackOutcome = resolveBudgetOutcome(budgetInput?.value);
        const submitLabel = document.getElementById('cfSubmitLabel');
        const showFailure = message => {
            if (status) {
                status.textContent = message;
                status.hidden = false;
                status.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'center' });
            }
        };
        const genericFailure = 'We couldn\u2019t send your enquiry. Your answers are still here, so please try again or email contact@p23africa.com.';
        const send = () => {
            const body = new FormData(form);
            body.set('flow_id', flowId);
            body.set('draft_key', draftKey);
            return fetch(form.action, {
                method: 'POST',
                body,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
        };
        const refreshToken = async () => {
            if (!form.dataset.tokenUrl) return false;
            try {
                const response = await fetch(form.dataset.tokenUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (!response.ok) return false;
                const data = await response.json();
                if (!data.token) return false;
                form.querySelectorAll('input[name="_token"]').forEach(input => { input.value = data.token; });
                document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.token);
                return true;
            } catch {
                return false;
            }
        };
        funnel('submit_clicked', '', false);
        saveDraft(3, { sendAttempted: true });
        submitting = true;
        next.disabled = true;
        back.disabled = true;
        form.setAttribute('aria-busy', 'true');
        if (submitLabel) submitLabel.textContent = 'Sending…';
        try {
            let response = await send();
            // Expired page/session token: fetch a fresh one and retry once.
            if (response.status === 419 && await refreshToken()) {
                response = await send();
            }
            const result = await response.json().catch(() => ({}));
            if (response.status === 422 && result.errors) {
                let firstStep = steps.length - 1;
                Object.entries(result.errors).forEach(([name, messages]) => {
                    const fieldName = name.split('.')[0];
                    error(fieldName, messages[0]);
                    const control = form.elements.namedItem(fieldName) || form.elements.namedItem(`${fieldName}[]`);
                    const element = control instanceof RadioNodeList ? control[0] : control;
                    if (element?.closest('.cf-step')) {
                        element.setAttribute('aria-invalid', 'true');
                        firstStep = Math.min(firstStep, steps.indexOf(element.closest('.cf-step')));
                    }
                });
                showStep(firstStep);
                if (status) {
                    status.textContent = 'Please check the highlighted fields and try again.';
                    status.hidden = false;
                }
                return;
            }
            // Only a confirmed save counts as success.
            if (!response.ok || result.success !== true) {
                funnel('failed', response.status, false);
                saveDraft(3, { sendAttempted: true, sendFailed: true });
                showFailure(response.status === 429
                    ? 'Too many attempts. Please wait a minute and try again.'
                    : genericFailure);
                return;
            }
            forgetDraft();
            const outcome = result.outcome && result.outcome.route ? result.outcome : fallbackOutcome;
            if ((outcome.route === 'consultation' || outcome.route === 'discovery') && outcome.url) {
                window.location.assign(outcome.url);
                return;
            }
            form.hidden = true;
            const success = document.getElementById('cfSuccess');
            if (success) {
                const successLink = document.getElementById('cfSuccessLink') || success.querySelector('a');
                if (successLink && outcome.url) {
                    successLink.href = outcome.url;
                }
                success.hidden = false;
                success.focus();
                success.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'start' });
            }
        } catch {
            funnel('failed', 'network', false);
            saveDraft(3, { sendAttempted: true, sendFailed: true });
            showFailure('We could not connect. Your answers are still here; please check your connection and try again, or email contact@p23africa.com.');
        } finally {
            submitting = false;
            next.disabled = false;
            back.disabled = current === 0;
            form.removeAttribute('aria-busy');
            if (submitLabel) submitLabel.textContent = 'Send enquiry';
        }
    });
    // Long placeholders: show the longest wording that fits the field at the current width.
    const placeholderFields = [...form.querySelectorAll('[data-placeholders]')];
    const measure = document.createElement('canvas').getContext('2d');
    // Start the number just after the dial code, so short codes leave more room for the placeholder.
    function fitDialCode() {
        const dial = document.getElementById('cfDialCode');
        if (!dial || !phoneInput || !dial.offsetParent) return;
        phoneInput.style.paddingLeft = `${Math.ceil(dial.offsetLeft + dial.offsetWidth + 10)}px`;
        fitPlaceholders();
    }
    function fitPlaceholders() {
        placeholderFields.forEach(input => {
            const options = input.dataset.placeholders.split('|');
            if (!input.offsetParent) return; // hidden step: fitted when shown
            const style = getComputedStyle(input);
            const available = input.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
            const placeholderStyle = getComputedStyle(input, '::placeholder');
            const placeholderSize = placeholderStyle.fontSize || style.fontSize;
            measure.font = `${style.fontWeight} ${placeholderSize} ${style.fontFamily}`;
            const spacing = parseFloat(placeholderStyle.letterSpacing || style.letterSpacing) || 0;
            const fits = text => measure.measureText(text).width + spacing * text.length <= available;
            input.placeholder = options.find(fits) || options[options.length - 1];
        });
    }
    let fitFrame = null;
    window.addEventListener('resize', () => {
        if (fitFrame) cancelAnimationFrame(fitFrame);
        fitFrame = requestAnimationFrame(fitDialCode);
    });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitDialCode).catch(() => {});

    // Refill answers saved earlier in this browser (not when the server sent the form back with errors).
    const restoreAnswers = () => {
        let stored = null;
        try { stored = JSON.parse(localStorage.getItem(ANSWERS_STORAGE) || 'null'); } catch { stored = null; }
        if (!stored || typeof stored.values !== 'object' || !stored.values) return false;
        if (!stored.savedAt || Date.now() - stored.savedAt > ANSWERS_MAX_AGE) {
            forgetDraft();
            return false;
        }
        const hasServerValues = [...form.querySelectorAll('.cf-error')].some(element => element.textContent.trim())
            || ['name', 'email', 'phone'].some(name => (form.elements.namedItem(name)?.value || '').trim() !== '');
        if (hasServerValues) return false;

        let restored = false;
        Object.entries(stored.values).forEach(([name, value]) => {
            if (name === 'expansion_markets[]') {
                (Array.isArray(value) ? value : []).forEach(market => {
                    marketInput.value = String(market);
                    addMarket();
                    restored = true;
                });
                return;
            }
            const control = form.elements.namedItem(name);
            if (!control) return;
            const items = control instanceof RadioNodeList ? [...control] : [control];
            items.forEach(element => {
                if (element.type === 'checkbox' || element.type === 'radio') {
                    const wanted = Array.isArray(value) ? value.map(String) : [String(value)];
                    const checked = wanted.includes(element.value);
                    if (element.checked !== checked) {
                        element.checked = checked;
                        element.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    if (checked) restored = true;
                } else if (value !== '' && value !== null && !Array.isArray(value)) {
                    element.value = String(value);
                    element.dispatchEvent(new Event('input', { bubbles: true }));
                    element.dispatchEvent(new Event('change', { bubbles: true }));
                    restored = true;
                }
            });
        });
        return restored;
    };
    if (restoreAnswers()) {
        const notice = document.getElementById('cfRestored');
        if (notice) {
            notice.hidden = false;
            document.getElementById('cfStartOver')?.addEventListener('click', () => {
                forgetDraft();
                window.location.reload();
            });
        }
    }
    showStep(0, false);
    fitPlaceholders();
    funnel('viewed');
    const firstError = [...form.querySelectorAll('.cf-error')].find(element => element.textContent.trim());
    if (firstError) {
        const index = steps.indexOf(firstError.closest('.cf-step'));
        if (index >= 0) showStep(index, false);
    }
})();

