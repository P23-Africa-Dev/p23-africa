/**
 * Reports how long a tracked page was actually visible (seconds), counting
 * only time while the tab is in front. Injected by InjectPageTimeTracker.
 */
(() => {
    const script = document.currentScript;
    if (!script || !script.dataset.visit || !script.dataset.sig) return;

    const MAX_SECONDS = 1800;
    const endpoint = script.dataset.endpoint || '/track-advanced';
    let visibleMs = 0;
    let visibleSince = document.visibilityState === 'visible' ? performance.now() : null;
    let lastSent = 0;

    const seconds = () => {
        const running = visibleSince === null ? 0 : performance.now() - visibleSince;
        return Math.min(MAX_SECONDS, Math.floor((visibleMs + running) / 1000));
    };

    const send = () => {
        const value = seconds();
        if (value < 1 || value <= lastSent) return;
        lastSent = value;
        const data = new FormData();
        data.append('_token', script.dataset.token || '');
        data.append('action', 'time_update');
        data.append('visit_id', script.dataset.visit);
        data.append('sig', script.dataset.sig);
        data.append('time_on_page', String(value));
        try {
            if (navigator.sendBeacon && navigator.sendBeacon(endpoint, data)) return;
            fetch(endpoint, { method: 'POST', body: data, keepalive: true, credentials: 'same-origin' }).catch(() => {});
        } catch {
            // Analytics must never affect the page.
        }
    };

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
