/**
 * Reports how long a tracked page was actually visible (seconds), counting
 * only time while the tab is in front. Injected by InjectPageTimeTracker.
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
})();
