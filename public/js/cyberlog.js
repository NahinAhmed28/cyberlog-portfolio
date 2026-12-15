/* Background hero video (Career): loops continuously with sound on by default.
 * Browsers only allow sound once the visitor has interacted with the site. When sound is refused,
 * the film keeps playing silently and its sound turns on at the first click, tap or key press. */
(() => {
    const initialize = () => {
        document.querySelectorAll('video[data-hero-background]').forEach(video => {
            const hero = video.closest('header') || document;
            const toggle = hero.querySelector('[data-hero-sound]');
            const label = toggle?.querySelector('span');
            const icon = toggle?.querySelector('i');
            const gestures = ['pointerdown', 'keydown', 'touchend'];
            let chosen = false; // The visitor used the sound button: never override their choice.

            const render = () => {
                if (!toggle) return;
                toggle.setAttribute('aria-pressed', String(!video.muted));
                if (label) label.textContent = video.muted ? 'Sound on' : 'Sound off';
                if (icon) icon.className = 'fas ' + (video.muted ? 'fa-volume-xmark' : 'fa-volume-high');
            };
            const play = () => {
                const playback = video.play();
                if (playback && typeof playback.catch === 'function') playback.catch(() => {});
            };
            const playWithSound = () => {
                video.muted = false;
                render();
                const playback = video.play();
                if (!playback || typeof playback.catch !== 'function') return;
                playback.catch(error => {
                    if (error.name !== 'NotAllowedError') return;
                    // Sound refused until the visitor interacts: keep the film running silently meanwhile.
                    video.muted = true;
                    render();
                    play();
                    gestures.forEach(type => document.addEventListener(type, unmuteOnGesture, { passive: true }));
                });
            };
            function unmuteOnGesture(event) {
                // The sound button handles its own click.
                if (toggle && toggle.contains(event.target)) return;
                gestures.forEach(type => document.removeEventListener(type, unmuteOnGesture));
                if (!chosen) playWithSound();
            }

            video.loop = true;
            // Some browsers pause background media in power-saving or after a tab switch; resume it.
            document.addEventListener('visibilitychange', () => { if (!document.hidden && video.paused) play(); });
            playWithSound();

            toggle?.addEventListener('click', () => {
                chosen = true;
                gestures.forEach(type => document.removeEventListener(type, unmuteOnGesture));
                video.muted = !video.muted;
                if (video.paused || !video.muted) play();
                render();
            });
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
})();

/* Cyberlog — Threat Console interactions
 * Scroll-reveal, count-up stats, and a live threat-feed ticker.
 * Degrades gracefully: without JS, all content is visible and static.
 */
(function () {
    'use strict';

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Mark JS active so CSS can hide-then-reveal (no-JS keeps everything visible)
    document.documentElement.classList.add('js');

    document.addEventListener('DOMContentLoaded', function () {

        /* ---------- Scroll reveal ---------- */
        // Tag common components so every page animates without per-page edits.
        var autoSelectors = [
            '.cl-step', '.cl-solution-card', '.cl-benefit', '.cl-case-card',
            '.cl-review', '.cl-price-card', '.cl-capability', '.cl-journey-item',
            '.cl-box', '.page-section-heading', '.cl-client-card', '.section-eyebrow'
        ];
        autoSelectors.forEach(function (sel) {
            document.querySelectorAll(sel).forEach(function (el) {
                if (!el.hasAttribute('data-reveal')) el.setAttribute('data-reveal', '');
            });
        });

        var reveal = document.querySelectorAll('[data-reveal]');

        if (reduce || !('IntersectionObserver' in window)) {
            reveal.forEach(function (el) { el.classList.add('is-in'); });
        } else {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    var el = entry.target;
                    // stagger by position among siblings
                    var sibs = Array.prototype.slice.call(el.parentNode.children);
                    var i = sibs.indexOf(el);
                    el.style.transitionDelay = Math.min(i, 8) * 70 + 'ms';
                    el.classList.add('is-in');
                    io.unobserve(el);
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

            reveal.forEach(function (el) { io.observe(el); });

            // Hero items are above the fold — reveal immediately with stagger
            document.querySelectorAll('[data-reveal][data-hero]').forEach(function (el, i) {
                el.style.transitionDelay = i * 110 + 'ms';
                requestAnimationFrame(function () { el.classList.add('is-in'); });
                io.unobserve(el);
            });
        }

        /* ---------- Count-up stats ---------- */
        function animateCount(el) {
            var target = parseFloat(el.getAttribute('data-count'));
            var suffix = el.getAttribute('data-suffix') || '';
            var decimals = (el.getAttribute('data-decimals') | 0);
            if (reduce) { el.textContent = target.toFixed(decimals) + suffix; return; }
            var start = performance.now(), dur = 1400;
            function tick(now) {
                var p = Math.min((now - start) / dur, 1);
                var eased = 1 - Math.pow(1 - p, 3);
                el.textContent = (target * eased).toFixed(decimals) + suffix;
                if (p < 1) requestAnimationFrame(tick);
            }
            requestAnimationFrame(tick);
        }
        var counters = document.querySelectorAll('[data-count]');
        if (counters.length) {
            if (!('IntersectionObserver' in window)) {
                counters.forEach(animateCount);
            } else {
                var cio = new IntersectionObserver(function (entries) {
                    entries.forEach(function (e) {
                        if (e.isIntersecting) { animateCount(e.target); cio.unobserve(e.target); }
                    });
                }, { threshold: 0.4 });
                counters.forEach(function (el) { cio.observe(el); });
            }
        }

        /* ---------- Live threat feed ---------- */
        var feed = document.getElementById('cl-feed');
        if (feed && !reduce && window.cyberlogContent?.events?.length) {
            var events = (window.cyberlogContent?.events || []);
            function ts() {
                var d = new Date();
                return d.toTimeString().slice(0, 8);
            }
            function push() {
                var ev = events[Math.floor(Math.random() * events.length)];
                var line = document.createElement('div');
                line.className = 'cl-feed-line';
                [['ts', ts()], [ev[0], '[' + ev[1] + ']'], ['', ev[2]]].forEach(function (part) {
                    var span = document.createElement('span'); span.className = part[0]; span.textContent = part[1]; line.appendChild(span);
                });
                feed.insertBefore(line, feed.firstChild);
                while (feed.children.length > 6) feed.removeChild(feed.lastChild);
            }
            push(); push(); push();
            setInterval(push, 1900);
        }

        /* ---------- SOC live operations console ---------- */
        var socLog = document.querySelector('[data-soc-live-log]');
        if (socLog && !reduce && window.cyberlogContent?.socEvents?.length) {
            var socEvents = (window.cyberlogContent?.socEvents || []);
            var alertStat = document.querySelector('[data-soc-stat="alerts"]');
            var blockedStat = document.querySelector('[data-soc-stat="blocked"]');
            var mttrStat = document.querySelector('[data-soc-stat="mttr"]');
            var socBars = document.querySelectorAll('.cl-soc-bars span');
            var alerts = parseInt(alertStat.textContent, 10) || 1204;
            var blocked = parseInt(blockedStat.textContent, 10) || 38;

            function socTime() { return new Date().toTimeString().slice(0, 8); }
            function updateSocConsole() {
                var event = socEvents[Math.floor(Math.random() * socEvents.length)];
                var row = document.createElement('p');
                row.className = 'is-new';
                row.append(document.createTextNode(socTime() + ' '));
                var status = document.createElement('span'); status.textContent = '[' + event[0] + ']';
                row.append(status, document.createTextNode(' ' + event[1]));
                socLog.insertBefore(row, socLog.firstChild);
                while (socLog.children.length > 5) socLog.removeChild(socLog.lastChild);

                alerts += Math.floor(Math.random() * 4) + 1;
                if (event[0] === 'BLOCKED' || event[0] === 'CONTAINED' || event[0] === 'DENIED') blocked += 1;
                alertStat.textContent = alerts;
                blockedStat.textContent = blocked;
                mttrStat.textContent = (0.4 + Math.random() * 0.2).toFixed(1) + 'h';

                socBars.forEach(function (bar) {
                    var height = Math.floor(22 + Math.random() * 52);
                    bar.style.height = height + '%';
                    bar.style.background = height > 62
                        ? 'linear-gradient(180deg, #bd7bff, rgba(109, 156, 255, .38))'
                        : 'linear-gradient(180deg, #6d9cff, rgba(47, 107, 255, .34))';
                });
            }
            setInterval(updateSocConsole, 1700);
        }

        /* ---------- Reusable particle network (any <canvas data-net>) ---------- */
        function initializeNetworks() {
        document.querySelectorAll('canvas[data-net]').forEach(function (cv) {
            var nctx = cv.getContext && cv.getContext('2d');
            if (!nctx) return;
            var nw, nh, pts = [], mp = { x: -9999, y: -9999 };
            var networkFrame = null, networkVisible = true;
            function nsize() { nw = cv.width = cv.offsetWidth; nh = cv.height = cv.offsetHeight; }
            function nseed() {
                nsize();
                var ct = Math.max(22, Math.min(80, Math.floor(nw * nh / 16000)));
                pts = [];
                for (var i = 0; i < ct; i++) {
                    pts.push({ x: Math.random() * nw, y: Math.random() * nh, vx: (Math.random() - 0.5) * 0.32, vy: (Math.random() - 0.5) * 0.32 });
                }
            }
            function nrender() {
                networkFrame = null;
                nctx.clearRect(0, 0, nw, nh);
                for (var i = 0; i < pts.length; i++) {
                    var n = pts[i];
                    if (!reduce) { n.x += n.vx; n.y += n.vy; if (n.x < 0 || n.x > nw) n.vx *= -1; if (n.y < 0 || n.y > nh) n.vy *= -1; }
                    nctx.beginPath(); nctx.arc(n.x, n.y, 1.5, 0, 6.2832); nctx.fillStyle = 'rgba(120,160,255,0.7)'; nctx.fill();
                    for (var j = i + 1; j < pts.length; j++) {
                        var m = pts[j], dx = n.x - m.x, dy = n.y - m.y, d = dx * dx + dy * dy;
                        if (d < 14000) {
                            nctx.beginPath(); nctx.moveTo(n.x, n.y); nctx.lineTo(m.x, m.y);
                            nctx.strokeStyle = 'rgba(91,140,255,' + (0.13 * (1 - d / 14000)) + ')'; nctx.lineWidth = 1; nctx.stroke();
                        }
                    }
                    var ux = n.x - mp.x, uy = n.y - mp.y, ud = ux * ux + uy * uy;
                    if (ud < 22000) {
                        nctx.beginPath(); nctx.moveTo(n.x, n.y); nctx.lineTo(mp.x, mp.y);
                        nctx.strokeStyle = 'rgba(255,47,85,' + (0.5 * (1 - ud / 22000)) + ')'; nctx.lineWidth = 1; nctx.stroke();
                    }
                }
                if (!reduce && networkVisible && !document.hidden) networkFrame = requestAnimationFrame(nrender);
            }
            function updateNetwork() {
                if (networkFrame !== null) cancelAnimationFrame(networkFrame);
                networkFrame = null;
                if (networkVisible && !document.hidden) nrender();
            }
            nseed(); updateNetwork();
            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function (entries) {
                    networkVisible = entries[0].isIntersecting;
                    updateNetwork();
                }).observe(cv);
            }
            document.addEventListener('visibilitychange', updateNetwork);
            window.addEventListener('resize', function () { nseed(); updateNetwork(); });
            var host = cv.closest('section, header') || cv.parentElement;
            host.addEventListener('mousemove', function (e) { var r = cv.getBoundingClientRect(); mp.x = e.clientX - r.left; mp.y = e.clientY - r.top; if (reduce) nrender(); });
            host.addEventListener('mouseleave', function () { mp.x = mp.y = -9999; if (reduce) nrender(); });
        });
        }
        // Decorative canvas work starts after the browser can paint page content.
        if ('requestIdleCallback' in window) {
            requestIdleCallback(initializeNetworks, { timeout: 1200 });
        } else {
            requestAnimationFrame(function () { requestAnimationFrame(initializeNetworks); });
        }
    });
})();

// Measure the closed header only: opening the mobile menu must not move the page.
(() => {
    const nav = document.getElementById('mainNav');
    if (!nav) return;
    const measure = () => {
        const bar = nav.querySelector('.navbar-brand');
        const toggle = nav.querySelector('.navbar-toggler');
        const styles = getComputedStyle(nav);
        const height = Math.max(bar?.offsetHeight || 44, toggle?.offsetHeight || 0)
            + parseFloat(styles.paddingTop) + parseFloat(styles.paddingBottom) + 1;
        document.documentElement.style.setProperty('--cl-header-height', `${height}px`);
    };
    new ResizeObserver(measure).observe(nav.querySelector('.navbar-brand') || nav);
    window.addEventListener('resize', measure);
    measure();
})();
