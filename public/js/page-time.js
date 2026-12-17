/**
 * Reports how long a tracked page was actually visible (seconds), counting
 * only time while the tab is in front, and the page's call-to-action clicks.
 * Injected by InjectPageTimeTracker.
 *
 * Reports: once after 3 seconds, every 30 seconds while visible, and when the
 * page is hidden or closed. A visit under a second still reports 0, which shows
 * the page ran in a real browser. The server only ever moves the value upwards.
 */
(() => {
    const script = document.currentScript;
    if (!script || !script.dataset.visit || !script.dataset.sig) return;

    const MAX_SECONDS = 1800;
    const FIRST_REPORT_MS = 3000;
    const REPORT_EVERY_MS = 30000;
    const endpoint = script.dataset.endpoint || '/pv';
    let visibleMs = 0;
    let visibleSince = document.visibilityState === 'visible' ? performance.now() : null;
    let lastSent = -1;

    const seconds = () => {
        const running = visibleSince === null ? 0 : performance.now() - visibleSince;
        return Math.min(MAX_SECONDS, Math.floor((visibleMs + running) / 1000));
    };

    const send = () => {
        const value = seconds();
        if (value <= lastSent) return;
        lastSent = value;
        const data = new FormData();
        data.append('visit_id', script.dataset.visit);
        data.append('sig', script.dataset.sig);
        data.append('time_on_page', String(value));
        try {
            if (navigator.sendBeacon && navigator.sendBeacon(endpoint, data)) return;
            fetch(endpoint, { method: 'POST', body: data, keepalive: true, credentials: 'omit' }).catch(() => {});
        } catch {
            // Analytics must never affect the page.
        }
    };

    const sendWhileVisible = () => {
        if (document.visibilityState === 'visible') send();
    };

    setTimeout(sendWhileVisible, FIRST_REPORT_MS);
    setInterval(sendWhileVisible, REPORT_EVERY_MS);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            if (visibleSince !== null) {
                visibleMs += performance.now() - visibleSince;
                visibleSince = null;
            }
            send();
        } else if (visibleSince === null) {
            visibleSince = performance.now();
        }
    });
    window.addEventListener('pagehide', send);

    // ---- Call-to-action clicks and form sends (POST /te) ----
    // An element can name its event with data-track="key"; otherwise known
    // links and forms are recognised by where they lead.
    const eventsEndpoint = script.dataset.events;
    if (!eventsEndpoint) return;

    const LINKS = [
        [/(^|\/)book-consultation(\/|$)/, 'book_consultation'],
        [/(^|\/)noel54\/interest-form(\/|$)/, 'apply_noel'],
        [/(^|\/)brn-form(\/|$)/, 'apply_brn'],
        [/(^|\/)african-expansion-for-manufacturers\/guide(\/|$)/, 'download_expansion_guide'],
    ];
    const FORMS = [
        [/(^|\/)contact\/?$/, 'submit_contact'],
        [/(^|\/)book-seat\//, 'register_event'],
        [/(^|\/)playbook\/download\/?$/, 'download_founders_playbook'],
        [/(^|\/)sales-book\/download\/?$/, 'download_sales_book'],
        [/(^|\/)ultimate-funding\/download\/?$/, 'download_ultimate_funding'],
        [/(^|\/)noel54\/interest-form\/?$/, 'apply_noel'],
    ];
    const OWN_HOST = /(^|\.)p23africa\.com$/i;

    const match = (rules, path) => {
        for (const [pattern, key] of rules) if (pattern.test(path)) return key;
        return null;
    };

    const textOf = (el) => (el.getAttribute('aria-label') || el.innerText || el.value || el.title || '')
        .replace(/\s+/g, ' ').trim().slice(0, 120);

    const linkKey = (a) => {
        const href = a.getAttribute('href') || '';
        if (/^mailto:/i.test(href)) return 'email_click';
        if (/^tel:/i.test(href)) return 'phone_click';
        let url;
        try { url = new URL(a.href, location.href); } catch { return null; }
        if (/(^|\.)(wa\.me|whatsapp\.com)$/i.test(url.hostname)) return 'whatsapp_click';
        if (url.hostname !== location.hostname && !OWN_HOST.test(url.hostname)) return null;
        return match(LINKS, url.pathname);
    };

    const report = (key, el, target, kind) => {
        const data = new FormData();
        data.append('visit_id', script.dataset.visit);
        data.append('sig', script.dataset.sig);
        data.append('key', key);
        data.append('label', textOf(el));
        if (target) data.append('target', target);
        if (kind) data.append('kind', kind);
        try {
            if (navigator.sendBeacon && navigator.sendBeacon(eventsEndpoint, data)) return;
            fetch(eventsEndpoint, { method: 'POST', body: data, keepalive: true, credentials: 'omit' }).catch(() => {});
        } catch {
            // Analytics must never affect the page.
        }
    };

    document.addEventListener('click', (event) => {
        const el = event.target instanceof Element ? event.target.closest('[data-track], a[href]') : null;
        if (!el || el.tagName === 'FORM') return;
        const key = el.dataset.track || (el.tagName === 'A' ? linkKey(el) : null);
        if (key) report(key, el, el.tagName === 'A' ? el.href : null, null);
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        let key = form.dataset.track || null;
        if (!key && (form.method || '').toLowerCase() === 'post') {
            try { key = match(FORMS, new URL(form.action, location.href).pathname); } catch { key = null; }
        }
        const button = event.submitter || form.querySelector('[type="submit"]') || form;
        if (key) report(key, button, null, 'form');
    }, true);
})();
