(function () {
    "use strict";

    function getBreakpoint(width) {
        if (width < 576) return "xs-mobile";
        if (width < 768) return "sm-mobile";
        if (width < 992) return "md-tablet";
        if (width < 1200) return "lg-laptop";
        return "xl-desktop";
    }

    function auditLayoutResponsiveness() {
        const vw = window.innerWidth || document.documentElement.clientWidth || 0;
        const sw = document.documentElement.scrollWidth || 0;
        const bp = getBreakpoint(vw);
        const horizontalOverflowPx = Math.max(0, sw - vw);

        const clippedOrOffscreen = [];
        const candidates = document.querySelectorAll("header, nav, main, section, .card, .login-card, .details-card, form, table, img");
        candidates.forEach(function (el) {
            const rect = el.getBoundingClientRect();
            if (rect.width === 0 && rect.height === 0) return;
            if (rect.right > vw + 2 || rect.left < -2) {
                clippedOrOffscreen.push({
                    tag: el.tagName.toLowerCase(),
                    id: el.id || null,
                    className: el.className || null,
                    overflowRightPx: Math.round(rect.right - vw),
                    overflowLeftPx: Math.round(Math.abs(Math.min(0, rect.left)))
                });
            }
        });

        const brokenImages = [];
        document.querySelectorAll("img").forEach(function (img) {
            if (img.complete && img.naturalWidth === 0) {
                brokenImages.push(img.getAttribute("src") || "(no src)");
            }
        });

        const isLayoutResponsive = horizontalOverflowPx === 0 && clippedOrOffscreen.length === 0;

        document.documentElement.dataset.viewportBreakpoint = bp;
        document.documentElement.dataset.layoutResponsive = isLayoutResponsive ? "true" : "false";
        document.documentElement.dataset.horizontalOverflow = String(horizontalOverflowPx);

        return {
            timestamp: new Date().toISOString(),
            viewportWidth: vw,
            viewportHeight: window.innerHeight || 0,
            scrollWidth: sw,
            breakpoint: bp,
            horizontalOverflowPx: horizontalOverflowPx,
            isLayoutResponsive: isLayoutResponsive,
            clippedElementsCount: clippedOrOffscreen.length,
            clippedElements: clippedOrOffscreen.slice(0, 10),
            brokenImages: brokenImages
        };
    }

    function monitorEventLoopLag(onLagDetected) {
        let lastTick = performance.now();
        setInterval(function () {
            const now = performance.now();
            const expected = 1000;
            const driftMs = Math.max(0, now - lastTick - expected);
            lastTick = now;

            if (driftMs > 120) {
                const report = {
                    type: "event-loop-lag",
                    lagMs: Math.round(driftMs),
                    breakpoint: getBreakpoint(window.innerWidth || 0),
                    at: new Date().toISOString()
                };
                if (typeof onLagDetected === "function") {
                    onLagDetected(report);
                }
            }
        }, 1000);
    }

    function monitorInputResponsiveness() {
        document.addEventListener("pointerdown", function (ev) {
            const start = performance.now();
            const target = ev.target && ev.target.closest ? ev.target.closest("button, a, input, select, textarea") : null;
            if (!target) return;

            requestAnimationFrame(function () {
                const paintDelayMs = Math.round(performance.now() - start);
                if (paintDelayMs > 100) {
                    window.DriveEasyResponsiveness.lastSlowInteraction = {
                        element: target.tagName.toLowerCase(),
                        text: (target.innerText || target.name || target.id || "").trim().slice(0, 40),
                        paintDelayMs: paintDelayMs,
                        at: new Date().toISOString()
                    };
                }
            });
        }, { passive: true });
    }

    let resizeTimer = null;
    function scheduleAudit() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            const latest = auditLayoutResponsiveness();
            window.DriveEasyResponsiveness.latestLayout = latest;
            window.dispatchEvent(new CustomEvent("driveeasy:responsiveness", { detail: latest }));
        }, 120);
    }

    window.DriveEasyResponsiveness = {
        latestLayout: null,
        lastLag: null,
        lastSlowInteraction: null,
        checkNow: function () {
            const res = auditLayoutResponsiveness();
            this.latestLayout = res;
            return res;
        }
    };

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            window.DriveEasyResponsiveness.checkNow();
        });
    } else {
        window.DriveEasyResponsiveness.checkNow();
    }

    window.addEventListener("load", function () {
        window.DriveEasyResponsiveness.checkNow();
    });

    window.addEventListener("resize", scheduleAudit, { passive: true });
    window.addEventListener("orientationchange", scheduleAudit, { passive: true });

    monitorEventLoopLag(function (lagReport) {
        window.DriveEasyResponsiveness.lastLag = lagReport;
    });

    monitorInputResponsiveness();
})();