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

    // Scrollbar bad diye exact viewport width CSS e pathai (full-bleed row + 5 card calc)
    function syncViewportWidth() {
        document.documentElement.style.setProperty('--eb-vw', document.documentElement.clientWidth + 'px');
    }
    syncViewportWidth();
    window.addEventListener('resize', syncViewportWidth);
    window.addEventListener('orientationchange', syncViewportWidth);
    window.addEventListener('load', syncViewportWidth);
    if ('ResizeObserver' in window) {
        new ResizeObserver(syncViewportWidth).observe(document.documentElement);
    }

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
            dragging: false,
            touching: false,
            visible: true,
            startX: 0,
            startL: 0,
            moved: false
        };
        // Home er product row gulo static : auto-slide bondho, manual scroll/drag cholbe.
        // Product page er desktop related products o static (manual scroll/drag), mobile e auto-slide cholbe.
        var isDesktopSide = !!el.closest('.pd-side') && window.matchMedia('(min-width: 992px)').matches;
        if (!el.classList.contains('eb-home-prod-marquee') && !isDesktopSide) {
            items.push(m);
        }

        // native image drag bondho (nahole drag e image tene nei)
        el.addEventListener('dragstart', function (e) { e.preventDefault(); });

        // hover e auto-slide pause kora hoy na : desktop e mouse cursor product
        // row er upore thakle o slide cholte thakbe

        // touch : native scroll cholbe, shudhu touch dhore rakha obosthay pause
        el.addEventListener('touchstart', function () { m.touching = true; }, { passive: true });
        el.addEventListener('touchend', function () { m.touching = false; m.resumeAt = performance.now() + RESUME_DELAY; }, { passive: true });
        el.addEventListener('touchcancel', function () { m.touching = false; m.resumeAt = performance.now() + RESUME_DELAY; }, { passive: true });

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
        else if (sl < 0) { delta = half; }
        if (delta) {
            el.scrollLeft = sl + delta;
            m.pos = el.scrollLeft;
            m.lastSet = el.scrollLeft;
            if (m.dragging) m.startL += delta;
        }
    }

    function step(m, dt, now) {
        var el = m.el;
        var half = m.half || m.track.scrollWidth / 2;
        var maxScroll = (m.half ? m.half * 2 : m.track.scrollWidth) - el.clientWidth;
        if (!half || maxScroll < half) return;   // loop korar moto content nai

        // keu (touch momentum / wheel / drag) scroll korle auto-slide pause
        if (Math.abs(el.scrollLeft - m.lastSet) > 1.5) {
            m.pos = el.scrollLeft;
            m.resumeAt = now + RESUME_DELAY;
        }

        var paused = reduceMotion || m.touching || m.dragging || now < m.resumeAt ||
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

    // Featured categories row : card duplicate kore seamless auto-scroll + manual scroll/drag
    function setupCat(el) {
        var originals = Array.prototype.slice.call(el.children);
        if (!originals.length) return;

        var cs = window.getComputedStyle(el);
        var gap = parseFloat(cs.columnGap || cs.gap) || 0;
        var sumW = 0;
        originals.forEach(function (node) { sumW += node.getBoundingClientRect().width || 0; });
        if (!sumW) return;
        var setW = sumW + gap * originals.length;

        // half e eto set rakhi jate loop er somoy track kono din shesh na hoy
        var halfSets = 1;
        while (halfSets * setW < el.clientWidth + 100) halfSets++;
        var totalSets = halfSets * 2;
        for (var s = 1; s < totalSets; s++) {
            originals.forEach(function (node) {
                var c = node.cloneNode(true);
                c.setAttribute('aria-hidden', 'true');
                var focusable = c.querySelectorAll('a,button,input,select,textarea,[tabindex]');
                focusable.forEach(function (f) { f.setAttribute('tabindex', '-1'); });
                el.appendChild(c);
            });
        }

        var m = {
            el: el,
            track: { scrollWidth: totalSets * setW },
            half: halfSets * setW,
            pos: el.scrollLeft,
            lastSet: el.scrollLeft,
            resumeAt: 0,
            dragging: false,
            touching: false,
            visible: true,
            startX: 0,
            startL: 0,
            moved: false
        };
        items.push(m);

        el.addEventListener('dragstart', function (e) { e.preventDefault(); });
        el.addEventListener('touchstart', function () { m.touching = true; }, { passive: true });
        el.addEventListener('touchend', function () { m.touching = false; m.resumeAt = performance.now() + RESUME_DELAY; }, { passive: true });
        el.addEventListener('touchcancel', function () { m.touching = false; m.resumeAt = performance.now() + RESUME_DELAY; }, { passive: true });

        el.addEventListener('mousedown', function (e) {
            if (e.button !== 0) return;
            if (el.scrollWidth <= el.clientWidth + 1) return;
            e.stopImmediatePropagation();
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
                var block = function (ev) { ev.preventDefault(); ev.stopPropagation(); };
                el.addEventListener('click', block, true);
                setTimeout(function () { el.removeEventListener('click', block, true); }, 0);
            }
        });

        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                m.visible = entries[0].isIntersecting;
            }, { rootMargin: '200px' }).observe(el);
        }
    }

    function init() {
        document.querySelectorAll('.eb-prod-marquee').forEach(setup);
        document.querySelectorAll('.eb-cat-row').forEach(setupCat);
        if (items.length) requestAnimationFrame(frame);
    }

    if (document.readyState === 'complete') init();
    else window.addEventListener('load', init);
})();