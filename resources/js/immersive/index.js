/**
 * Immersive homepage (components/immersive/*): chapter rail, panel reveals, counters, marquee, solid bar,
 * then the three.js stage (./scene.js, its own chunk) after the first paint.
 * Loaded by app.js only when the page has [data-immersive]. If anything here fails, the server-rendered page is complete.
 */

import { initChurches } from './churches';

const reduce = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Chapter rail + scroll progress in chapter units (0 = hero, 1 = the next chapter, ...). */
function initChapters(root, chapters) {
    const rail = root.querySelector('[data-imm-rail]');
    const links = chapters.map((chapter) => {
        const a = document.createElement('a');
        a.href = '#' + chapter.id;
        const label = document.createElement('span');
        label.className = 'imm-mono';
        label.textContent = chapter.dataset.name || '';
        a.append(label, document.createElement('i'));
        rail?.append(a);
        return a;
    });

    let progress = 0;
    let active = -1;
    const measure = () => {
        const y = window.scrollY + window.innerHeight * 0.5;
        let idx = 0;
        chapters.forEach((chapter, i) => {
            const r = chapter.getBoundingClientRect();
            const top = r.top + window.scrollY;
            if (y >= top) idx = i + Math.min(1, (y - top) / Math.max(1, r.height));
        });
        progress = Math.max(0, Math.min(chapters.length - 1, idx - 0.5));
        const n = Math.round(progress);
        if (n !== active) {
            active = n;
            links.forEach((a, i) => {
                a.classList.toggle('imm-on', i === n);
                if (i === n) a.setAttribute('aria-current', 'location');
                else a.removeAttribute('aria-current');
            });
        }
    };

    window.addEventListener('scroll', measure, { passive: true });
    window.addEventListener('resize', measure);
    measure();

    return () => progress;
}

/** Panels fade up as their chapter arrives. Never with reduced motion (the CSS keeps them visible). */
function initReveal(chapters) {
    if (reduce() || !('IntersectionObserver' in window)) return;
    const io = new IntersectionObserver(
        (entries) => entries.forEach((e) => {
            if (e.isIntersecting) {
                e.target.classList.add('imm-in');
                io.unobserve(e.target);
            }
        }),
        { threshold: 0.2 },
    );
    // Chapters already on screen (e.g. a /#contact link) are shown at once, so nothing blinks.
    chapters.forEach((chapter) => {
        const r = chapter.getBoundingClientRect();
        if (r.top < window.innerHeight && r.bottom > 0) chapter.classList.add('imm-in');
        else io.observe(chapter);
    });
    document.documentElement.classList.add('imm-ready');
}

/** About readouts count up from zero once (the real value is already in the HTML). */
function initCounters(root) {
    if (reduce() || !('IntersectionObserver' in window)) return;
    const io = new IntersectionObserver(
        (entries) => entries.forEach((e) => {
            if (!e.isIntersecting) return;
            io.unobserve(e.target);
            const el = e.target;
            const to = Number(el.dataset.count) || 0;
            const t0 = performance.now();
            const step = (t) => {
                const p = Math.min(1, (t - t0) / 1400);
                el.textContent = String(Math.round((1 - Math.pow(1 - p, 3)) * to)).padStart(2, '0');
                if (p < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        }),
        { threshold: 0.6 },
    );
    root.querySelectorAll('[data-count]').forEach((el) => io.observe(el));
}

/** Marquee speeds up and skews with scroll velocity. Runs only while on screen and never with reduced motion. */
function initMarquee(root) {
    const track = root.querySelector('[data-imm-marquee]');
    if (!track || reduce()) return;
    let mx = 0;
    let lastY = window.scrollY;
    let vel = 0;
    let onScreen = false;
    let raf = 0;
    const tick = () => {
        raf = 0;
        if (!onScreen || document.hidden) return;
        const y = window.scrollY;
        vel += (y - lastY - vel) * 0.12;
        lastY = y;
        mx -= 0.6 + Math.abs(vel) * 0.25;
        const third = track.scrollWidth / 3;
        if (third > 0 && -mx > third) mx += third;
        track.style.setProperty('--mx', mx + 'px');
        track.style.setProperty('--sk', Math.max(-10, Math.min(10, -vel * 0.4)) + 'deg');
        raf = requestAnimationFrame(tick);
    };
    const start = () => {
        if (!raf) raf = requestAnimationFrame(tick);
    };
    if ('IntersectionObserver' in window) {
        new IntersectionObserver((entries) => {
            onScreen = entries[0].isIntersecting;
            lastY = window.scrollY;
            if (onScreen) start();
        }).observe(track);
    }
    document.addEventListener('visibilitychange', start);
}

/** The header turns solid after the hero. */
function initBar(root) {
    const bar = root.querySelector('[data-imm-bar]');
    if (!bar) return;
    const sync = () => bar.classList.toggle('imm-solid-bar', window.scrollY > window.innerHeight * 0.6);
    window.addEventListener('scroll', sync, { passive: true });
    sync();
}

/** Set by the 3D stage: the cross's position on screen, or null. */
let crossScreen = null;

/**
 * Homepage theme switch (docs/design/homepage-immersive/3d.html): the new theme is revealed by a soft circle that grows
 * out of the cross (hero on screen) or the toggle (scrolled), 500ms, with native View Transitions. No flash, no colour
 * fade: html.vt switches CSS transitions off while it runs. Reduced motion or no View Transitions: a 0.4s crossfade.
 * Intercepts the site toggle's click (capture phase) and keeps its Alpine state, storage key and theme-change event.
 */
function initThemeSwitch(root) {
    const btn = root.querySelector('[data-imm-theme-switch]');
    if (!btn) return;
    const html = document.documentElement;
    let busy = false;

    const setTheme = (dark) => {
        html.classList.toggle('dark', dark);
        html.style.colorScheme = dark ? 'dark' : 'light';
        try {
            localStorage.setItem('theme', dark ? 'dark' : 'light');
        } catch {
            // storage blocked: the theme still switches for this visit
        }
        try {
            const data = window.Alpine?.$data ? window.Alpine.$data(btn) : null;
            if (data) data.dark = dark;
        } catch {
            // no Alpine scope: the icon follows on the next load
        }
        window.dispatchEvent(new CustomEvent('theme-change', { detail: { dark } }));
        // Let Alpine swap the icon before the new view is captured.
        return window.Alpine?.nextTick ? new Promise((resolve) => window.Alpine.nextTick(resolve)) : Promise.resolve();
    };

    // Capture phase on the button itself: runs before (and stops) the Alpine @click on the same element.
    // Keep the Alpine handler on this element; on a wrapper it would also toggle (a double switch).
    btn.addEventListener(
        'click',
        (event) => {
            event.preventDefault();
            event.stopImmediatePropagation();
            if (busy) return;
            const dark = !html.classList.contains('dark');

            // Motion off, no View Transitions, an embedded Electron browser (VS Code's built-in browser), or Brave: these
            // crash their render process (Brave: "Aw, Snap! STATUS_BREAKPOINT") on repeated snapshot transitions over the
            // WebGL canvas, so they get a calm crossfade. Brave sets navigator.brave; its user agent looks like Chrome.
            if (reduce() || !document.startViewTransition || /Electron\//.test(navigator.userAgent) || 'brave' in navigator) {
                html.classList.add('tfade');
                setTheme(dark);
                setTimeout(() => html.classList.remove('tfade'), 450);
                return;
            }

            busy = true;
            // Origin: the cross when the hero is on screen, else the toggle.
            let o = window.scrollY < window.innerHeight * 0.5 && crossScreen ? crossScreen() : null;
            if (!o) {
                const r = btn.getBoundingClientRect();
                o = { x: r.left + r.width / 2, y: r.top + r.height / 2 };
            }
            const far = Math.hypot(Math.max(o.x, window.innerWidth - o.x), Math.max(o.y, window.innerHeight - o.y)) + 100;
            html.style.setProperty('--tx', o.x + 'px');
            html.style.setProperty('--ty', o.y + 'px');
            html.classList.add('vt'); // no colour fades inside the new view, so nothing blinks
            try {
                const vt = document.startViewTransition(() => setTheme(dark));
                vt.ready
                    .then(() =>
                        html.animate(
                            { '--tr': ['0px', far + 'px'], filter: ['blur(6px)', 'blur(0px)'] },
                            // fill forwards: without it the mask snaps back to 0 for a frame at the end and the old theme flashes.
                            { duration: 500, easing: 'cubic-bezier(.3,.6,.2,1)', fill: 'forwards', pseudoElement: '::view-transition-new(root)' },
                        ),
                    )
                    .catch(() => {});
                const done = () => {
                    html.classList.remove('vt');
                    busy = false;
                };
                vt.finished.then(done, done);
            } catch {
                html.classList.remove('vt');
                busy = false;
                setTheme(dark);
            }
        },
        true,
    );
}

/** The three.js stage, after first paint. Falls back to the static page when WebGL or the chunk is not available. */
function initStage(chapters, getProgress) {
    const canvas = document.getElementById('imm-gl');
    if (!canvas) return;
    const fallback = () => {
        document.documentElement.classList.add('imm-no3d');
        canvas.remove();
    };
    const start = () =>
        import('./scene')
            .then(({ startScene }) => startScene(canvas, { chapters, getProgress, reduce: reduce() }))
            .then((stage) => {
                if (!stage) return fallback();
                crossScreen = stage.crossScreen || null;
            })
            .catch((error) => {
                console.error(error);
                fallback();
            });

    // Let the first paint (text) happen before the 3D code is fetched and the particles are built.
    const idle = (fn) => ('requestIdleCallback' in window ? requestIdleCallback(fn, { timeout: 1200 }) : setTimeout(fn, 200));
    const go = () => requestAnimationFrame(() => idle(start));
    // Building the particles during the opening intro (components/immersive/intro) makes the intro stutter.
    if (window.cogIntroPlaying) window.addEventListener('cog-intro:done', go, { once: true });
    else go();
}

export function initImmersive(root) {
    const chapters = [...document.querySelectorAll('[data-chapter]')].filter((c) => c.id);
    const steps = [
        () => initBar(root),
        () => initThemeSwitch(root),
        () => initReveal(chapters),
        () => initCounters(root),
        () => initMarquee(root),
        () => initChurches(root),
        () => {
            const getProgress = initChapters(root, chapters);
            initStage(chapters, getProgress);
        },
    ];
    // Each part is isolated so one failure never breaks the others.
    steps.forEach((step) => {
        try {
            step();
        } catch (error) {
            console.error(error);
        }
    });
}
