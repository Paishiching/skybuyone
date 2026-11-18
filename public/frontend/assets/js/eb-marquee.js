/* =====================================================================
   EB product marquee : auto-slide + manual scroll (touch swipe, mouse drag,
   trackpad / shift+wheel). Auto-slide scrollLeft diye hoy, tai user jokhon
   scroll kore auto-slide thamey, 2.5s por abar cholte thake.
   Markup : .eb-prod-marquee > .eb-prod-track > .eb-prod-group x12 (6 + 6 duplicate)
   ===================================================================== */
(function () {
    'use strict';

    var SPEED = 45;          // px per second
    var RESUME_DELAY = 2500; // ms : user scroll er por koto por abar cholbe
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var canHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;

    var items = [];
    var lastTs = 0;

    function setup(el) {
        var track = el.querySelector('.eb-prod-track');
        if (!track) return;

        var m = {
            el: el,
            track: track,
            pos: el.scrollLeft,
            lastSet: el.scrollLeft,
            resumeAt: 0,
            hovering: false,
            dragging: false,
            visible: true,
            startX: 0,
            startL: 0,
            moved: false
        };
        items.push(m);

        // native image drag bondho (nahole drag e image tene nei)
        el.addEventListener('dragstart', function (e) { e.preventDefault(); });

        // desktop hover e pause
        if (canHover) {
            el.addEventListener('mouseenter', function () { m.hovering = true; });
            el.addEventListener('mouseleave', function () { m.hovering = false; });
        }

        // touch : native scroll cholbe, shudhu auto-slide pause
        el.addEventListener('touchstart', function () { m.resumeAt = performance.now() + 60000; }, { passive: true });
        el.addEventListener('touchend', function () { m.resumeAt = performance.now() + RESUME_DELAY; }, { passive: true });
        el.addEventListener('touchcancel', function () { m.resumeAt = performance.now() + RESUME_DELAY; }, { passive: true });

        // mouse drag (desktop)
        el.addEventListener('mousedown', function (e) {
            if (e.button !== 0) return;
            // horizontal scroll nai (jemon desktop e related products vertical list) hole kichu korbe na
            if (el.scrollWidth <= el.clientWidth + 1) return;
            e.stopImmediatePropagation();   // main.js e purono drag code thakle double-drag na hoy
            m.dragging = true;
            m.moved = false;
            m.startX = e.clientX;
            m.startL = el.scrollLeft;
        }, true);

        window.addEventListener('mousemove', function (e) {
            if (!m.dragging) return;
            var dx = e.clientX - m.startX;
            if (!m.moved && Math.abs(dx) > 4) {
                m.moved = true;
                el.classList.add('eb-mouse-dragging');
            }
            if (m.moved) {
                el.scrollLeft = m.startL - dx;
                e.preventDefault();
            }
        });

        window.addEventListener('mouseup', function () {
            if (!m.dragging) return;
            m.dragging = false;
            el.classList.remove('eb-mouse-dragging');
            m.resumeAt = performance.now() + RESUME_DELAY;
            if (m.moved) {
                // drag er por accidentally link/card click hoye jeno na jay
                var block = function (ev) { ev.preventDefault(); ev.stopPropagation(); };
                el.addEventListener('click', block, true);
                setTimeout(function () { el.removeEventListener('click', block, true); }, 0);
            }
        });

        // offscreen hole kaj korbe na
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                m.visible = entries[0].isIntersecting;
            }, { rootMargin: '200px' }).observe(el);
        }
    }

    // scrollLeft ke [0, half) er moddhe rakhe : duplicate half thakay seamless loop
    function wrap(m, half) {
        var el = m.el;
        var sl = el.scrollLeft;
        var delta = 0;
        if (sl >= half) { delta = -half; }
        else if (sl <= 0) { delta = half; }
        if (delta) {
            el.scrollLeft = sl + delta;
            m.pos = el.scrollLeft;
            m.lastSet = el.scrollLeft;
            if (m.dragging) m.startL += delta;
        }
    }

    function step(m, dt, now) {
        var el = m.el;
        var half = m.track.scrollWidth / 2;
        var maxScroll = m.track.scrollWidth - el.clientWidth;
        if (!half || maxScroll < half) return;   // loop korar moto content nai

        // keu (touch momentum / wheel / drag) scroll korle auto-slide pause
        if (Math.abs(el.scrollLeft - m.lastSet) > 1.5) {
            m.pos = el.scrollLeft;
            m.resumeAt = now + RESUME_DELAY;
        }

        var paused = reduceMotion || m.hovering || m.dragging || now < m.resumeAt ||
                     el.classList.contains('spec-open');

        if (paused) {
            m.pos = el.scrollLeft;
            m.lastSet = el.scrollLeft;
            wrap(m, half);
            return;
        }

        m.pos += SPEED * dt;
        el.scrollLeft = m.pos;
        m.lastSet = el.scrollLeft;
        wrap(m, half);
    }

    function frame(ts) {
        var dt = lastTs ? Math.min(0.05, (ts - lastTs) / 1000) : 0;
        lastTs = ts;
        for (var i = 0; i < items.length; i++) {
            if (items[i].visible) step(items[i], dt, ts);
        }
        requestAnimationFrame(frame);
    }

    function init() {
        document.querySelectorAll('.eb-prod-marquee').forEach(setup);
        if (items.length) requestAnimationFrame(frame);
    }

    if (document.readyState === 'complete') init();
    else window.addEventListener('load', init);
})();