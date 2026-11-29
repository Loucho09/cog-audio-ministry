/**
 * Hero CSS console driver (spec: brain/Features/hero-css-console.md, markup: home/partials/hero-console.blade.php).
 *
 * The console is complete without this file (static meter levels and fader positions come from the server). Here:
 * - Meters (--lv per channel) update about 12 times a second. Attack is instant, release falls a little each update.
 * - Faders (a transform on the cap) are written about 30 times a second: the PASTOR fader rides up and down, the others
 *   drift gently. Only channels that are visible at the current breakpoint are animated (hidden ones measure 0).
 *   The PLAYBK channel is muted, so its meter stays at 0.
 * - Everything pauses when the hero is off-screen, the tab is hidden, or the live 3D desk covers the console (.is-3d).
 *   The CSS camera drift pauses too (data-paused).
 * - Reduced motion: nothing runs. The preference is watched: switching it on stops the loop at once, switching it off
 *   starts it again.
 */
const METER_MS = 80; // about 12 updates a second
const FADER_MS = 33; // about 30 writes a second
const CAP_PX = 34; // fader cap height (app.css .hc-cap)

export function initHeroConsole(hero) {
    const root = hero.querySelector('[data-hero-console]');
    if (!root) return () => {};
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    const channels = Array.from(root.querySelectorAll('[data-ch]')).map((el, i) => {
        const cap = el.querySelector('[data-cap]');
        return {
            el,
            i,
            pastor: el.hasAttribute('data-pastor'),
            muted: el.hasAttribute('data-muted'),
            met: el.querySelector('[data-met]'),
            cap,
            slot: cap?.parentElement ?? null,
            base: 0.4 + (((i + 2) * 53) % 150) / 150 * 0.45, // the cap's resting position (0 top, 1 bottom)
            level: 0,
            track: 0,
        };
    });
    // The script positions the caps with a transform from the top of the slot (the server used top: calc(--f)).
    // Slot height minus the cap, per channel. Hidden channels (other breakpoints) measure 0 and are skipped. A paused
    // console keeps its caps where they were, scaled to the new height.
    const place = (c, pos) => c.cap && (c.cap.style.transform = `translateY(${(pos * c.track).toFixed(1)}px)`);
    let active = []; // the channels that are visible at this breakpoint
    const measure = () => {
        channels.forEach((c) => {
            c.track = Math.max(0, (c.slot?.clientHeight ?? 0) - CAP_PX);
        });
        active = channels.filter((c) => c.track > 0);
        active.forEach((c) => place(c, c.pos));
    };
    // Caps are positioned here, before the first frame, from the same resting values the server used (no jump).
    channels.forEach((c) => {
        c.pos = c.pastor ? 0.22 : c.base;
        if (c.cap) c.cap.style.top = '0';
    });
    const resize = new ResizeObserver(measure);
    resize.observe(root);
    measure();

    let t = 0;
    let lastMeter = 0;
    let lastFader = 0;
    let frame = 0;
    let onScreen = true;

    const run = () => onScreen && !document.hidden && !reduced.matches && !hero.classList.contains('is-3d');

    const step = (now) => {
        frame = 0;
        if (!run()) return;
        t += 0.03;
        const faders = now - lastFader > FADER_MS;
        const meters = now - lastMeter > METER_MS;
        if (!faders && !meters) {
            frame = requestAnimationFrame(step);
            return;
        }
        if (faders) lastFader = now;
        if (meters) lastMeter = now;

        for (const c of active) {
            const pos = (c.pos = c.pastor ? 0.22 + Math.sin(t * 0.7) * 0.17 : c.base + Math.sin(t * 0.25 + c.i) * 0.02);
            if (faders) place(c, pos);
            if (!meters) continue;
            // Louder when the fader is up (small pos), PASTOR the loudest. Muted channels stay at 0.
            const target = c.muted ? 0 : (c.pastor ? 0.4 : 0.24) + (1 - pos) * 0.15 + Math.abs(Math.sin(t * 3 + c.i * 1.7)) * (c.pastor ? 0.3 : 0.2) + Math.random() * 0.05;
            c.level = Math.max(Math.min(target, 1), c.level - 0.07);
            c.met.style.setProperty('--lv', c.level.toFixed(3));
        }
        frame = requestAnimationFrame(step);
    };

    const update = () => {
        root.toggleAttribute('data-paused', !run());
        if (run() && !frame) frame = requestAnimationFrame(step);
    };

    const intersection = new IntersectionObserver(([entry]) => {
        onScreen = entry.isIntersecting;
        update();
    });
    intersection.observe(hero);
    // The live desk covers the console: stop while .is-3d is on, start again if the desk goes away.
    const classWatch = new MutationObserver(update);
    classWatch.observe(hero, { attributes: true, attributeFilter: ['class'] });
    document.addEventListener('visibilitychange', update);
    // Reduced motion switched on or off while the page is open: stop or start the loop (caps keep their last position).
    reduced.addEventListener('change', update);
    update();

    return () => {
        cancelAnimationFrame(frame);
        frame = 0;
        intersection.disconnect();
        classWatch.disconnect();
        resize.disconnect();
        document.removeEventListener('visibilitychange', update);
        reduced.removeEventListener('change', update);
        root.setAttribute('data-paused', '');
    };
}
