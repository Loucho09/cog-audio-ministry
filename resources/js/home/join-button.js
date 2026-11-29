/**
 * The hero's Join us button (spec: brain/Features/hero-console-story.md). Markup: components/home/join-cta.blade.php.
 *
 * - Meter bars: five bars bounce like a live signal (random heights every ~160ms, ~90ms on hover).
 * - Sonar: every 4s (5s on touch, brain/Features/mobile-pass.md) two rings ripple out, 350ms apart. The running
 *   border light is CSS (app.css .join-border).
 * - Touch (no fine pointer): no hover effects; the press scale starts on touch-down so the tap feels instant.
 * - Off-screen (IntersectionObserver): sonar, meters and the border light pause.
 * - Hover (fine pointer): the label scrambles and settles on "Join Us", the arrow slides 5px, the button scales to 1.04.
 * - Magnet (fine pointer): within ~160px the button leans toward the cursor (max 15px), elastic return on leave.
 * - Click: press 0.95 -> 1.04, three sound-wave rings burst, the label scrambles to "Let's go", then the form opens
 *   after ~400ms. Modified clicks (new tab, etc.) are left to the browser.
 *
 * Reduced motion never reaches this file (app.js), so the bars stay static there, as specified.
 */
import gsap from 'gsap';
import { ScrambleTextPlugin } from 'gsap/ScrambleTextPlugin';

gsap.registerPlugin(ScrambleTextPlugin);

const CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
const MAGNET_RANGE = 160;
const MAGNET_MAX = 15;

/** Distance from a point to a rectangle (0 inside it). */
function distanceToRect(x, y, rect) {
    const dx = Math.max(rect.left - x, 0, x - rect.right);
    const dy = Math.max(rect.top - y, 0, y - rect.bottom);
    return Math.hypot(dx, dy);
}

export function initJoinButton(wrap) {
    const button = wrap.querySelector('[data-join-button]');
    const label = wrap.querySelector('[data-join-label]');
    const arrow = wrap.querySelector('[data-join-arrow]');
    if (!button || !label) return () => {};

    const bars = Array.from(wrap.querySelectorAll('[data-join-meter] i'));
    const rings = Array.from(wrap.querySelectorAll('[data-join-ring]'));
    const bursts = Array.from(wrap.querySelectorAll('[data-join-burst]'));
    const text = label.textContent.trim();
    const fineQuery = window.matchMedia('(hover: hover) and (pointer: fine)');
    const fine = fineQuery.matches;
    const undo = [];
    let scrollTimer = 0;
    let isScrolling = false;
    const listen = (target, type, handler, options) => {
        target.addEventListener(type, handler, options);
        undo.push(() => target.removeEventListener(type, handler, options));
    };

    // Meter bars ------------------------------------------------------------------------------------------
    let hover = false;
    let meterTimer = 0;
    const bounce = () => {
        bars.forEach((bar) =>
            gsap.to(bar, { scaleY: gsap.utils.random(0.18, 1), duration: hover ? 0.08 : 0.14, ease: 'power1.out', overwrite: true }),
        );
        meterTimer = window.setTimeout(bounce, hover ? 90 : 160);
    };
    const stopMeters = () => {
        clearTimeout(meterTimer);
        meterTimer = 0;
    };

    // Sonar: two rings, 350ms apart, once every 4 seconds. The rings grow evenly (no vertical stretch), so they stay a
    // halo around the button and never read as a separate line under it.
    const sonarEvery = fine ? 4 : 5;
    const sonar = gsap.timeline({ repeat: -1, repeatDelay: sonarEvery - 1.75, paused: true });
    rings.forEach((ring, i) =>
        sonar.fromTo(ring, { scale: 1, opacity: 0.6 }, { scale: 1.12, opacity: 0, duration: 1.4, ease: 'power2.out' }, i * 0.35),
    );

    // Running border light: the SVG rect is sized to the button and kept in sync (ResizeObserver), so the light runs
    // on the button's own rounded edge at any width.
    const border = button.querySelector('.join-border rect');
    // The stroke (1.5px, app.css) is centred on the rect's edge, so the rect is inset by half of it: the light then
    // runs on the button's own edge, not half a pixel outside it. offsetWidth/offsetHeight ignore the press scale,
    // and the svg scales with the button, so the rect stays exact through the press animation.
    const BORDER_INSET = 0.75;
    const BORDER_RADIUS = 6; // rounded-console
    const syncBorder = () => {
        if (!border) return;
        const w = button.offsetWidth;
        const h = button.offsetHeight;
        // The svg is the button's exact px box (1 unit = 1px), so the rect coordinates below are real pixels.
        const svg = border.ownerSVGElement;
        svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
        svg.style.width = `${w}px`;
        svg.style.height = `${h}px`;
        border.setAttribute('x', BORDER_INSET);
        border.setAttribute('y', BORDER_INSET);
        border.setAttribute('width', Math.max(0, w - BORDER_INSET * 2));
        border.setAttribute('height', Math.max(0, h - BORDER_INSET * 2));
        border.setAttribute('rx', Math.max(0, BORDER_RADIUS - BORDER_INSET));
    };
    syncBorder();
    const sizing = border && 'ResizeObserver' in window ? new ResizeObserver(syncBorder) : null;
    sizing?.observe(button);

    // Pause everything while the button is off-screen.
    const observer = new IntersectionObserver(([entry]) => {
        const visible = entry.isIntersecting;
        wrap.classList.toggle('is-offscreen', !visible);
        if (visible) {
            sonar.resume();
            if (!meterTimer) bounce();
        } else {
            sonar.pause();
            stopMeters();
        }
    });
    observer.observe(wrap);

    // Scroll guard: a pointer that enters while the page scrolls (or within 150ms after) does not start a scramble.
    const onScroll = () => {
        isScrolling = true;
        clearTimeout(scrollTimer);
        scrollTimer = window.setTimeout(() => {
            isScrolling = false;
        }, 150);
    };
    listen(window, 'scroll', onScroll, { passive: true });
    listen(window, 'wheel', onScroll, { passive: true });

    // Label scramble. Only one runs at a time: a new one kills the old one, then starts from the original text. Every
    // scramble ends on its exact target text (onComplete), and an interrupted one falls back to the original.
    let scrambleTween = null;
    const setLabel = (value, duration) => {
        scrambleTween?.kill();
        label.textContent = text;
        scrambleTween = gsap.to(label, {
            duration,
            ease: 'none',
            scrambleText: { text: value, chars: CHARS, speed: 0.6 },
            onComplete: () => {
                label.textContent = value;
            },
            onInterrupt: () => {
                label.textContent = text;
            },
        });
    };

    // Hover and magnet (fine pointers only) ---------------------------------------------------------------
    if (fine) {
        // Scramble only for a mouse on a fine pointer, and never while the page is scrolling. Touch never scrambles.
        listen(button, 'pointerenter', (event) => {
            // After a click the label reads "Let's go": a pointer entering now must not overwrite it.
            if (event.pointerType !== 'mouse' || isScrolling || !fineQuery.matches || leaving) return;
            setLabel(text, 0.4);
        });
        listen(button, 'mouseenter', () => {
            hover = true;
            gsap.to(arrow, { x: 5, duration: 0.3, ease: 'power3.out' });
            gsap.to(button, { scale: 1.04, duration: 0.3, ease: 'power3.out' });
        });
        listen(button, 'mouseleave', () => {
            hover = false;
            gsap.to(arrow, { x: 0, duration: 0.3, ease: 'power3.out' });
            gsap.to(button, { scale: 1, duration: 0.3, ease: 'power3.out' });
        });

        const xTo = gsap.quickTo(wrap, 'x', { duration: 0.4, ease: 'power3.out' });
        const yTo = gsap.quickTo(wrap, 'y', { duration: 0.4, ease: 'power3.out' });
        let engaged = false;
        let returning = null;
        listen(
            window,
            'pointermove',
            (event) => {
                // Off-screen or faded out by the hero story (inert): no magnet, and no layout reads.
                if (wrap.classList.contains('is-offscreen') || wrap.closest('[inert]')) return;
                const rect = button.getBoundingClientRect();
                const near = distanceToRect(event.clientX, event.clientY, rect) < MAGNET_RANGE;
                if (near) {
                    returning?.kill();
                    returning = null;
                    engaged = true;
                    const dx = event.clientX - (rect.left + rect.width / 2);
                    const dy = event.clientY - (rect.top + rect.height / 2);
                    xTo(gsap.utils.clamp(-MAGNET_MAX, MAGNET_MAX, dx * 0.12));
                    yTo(gsap.utils.clamp(-MAGNET_MAX, MAGNET_MAX, dy * 0.2));
                } else if (engaged) {
                    engaged = false;
                    returning = gsap.to(wrap, { x: 0, y: 0, duration: 1.1, ease: 'elastic.out(1, 0.35)', overwrite: true });
                }
            },
            { passive: true },
        );
    }

    // Touch press: the click only fires on release, so start the press scale on touch-down; a cancelled touch
    // (scroll, drag off) springs back. Filtered by pointerType, not `fine`, so touch laptops get it too.
    let leaving = false;
    let pressed = false;
    listen(button, 'pointerdown', (event) => {
        if (event.pointerType === 'mouse' || leaving) return;
        pressed = true;
        gsap.to(button, { scale: 0.95, duration: 0.08, ease: 'power2.out', overwrite: 'auto' });
    });
    const release = () => {
        if (!pressed || leaving) return;
        pressed = false;
        gsap.to(button, { scale: 1, duration: 0.25, ease: 'power3.out', overwrite: 'auto' });
    };
    listen(button, 'pointercancel', release);
    listen(button, 'pointerleave', release);

    // Click: press, burst, "Let's go"; then the join form opens. The link is not prevented: its #join anchor is handled by
    // the page's same-page scroll (index.js, Lenis or instant on phones), so the glide and the press run together.
    // The 'join:open' event (no detail needed) is dispatched after the press. The form may lock the page scroll
    // (body overflow-hidden), which would stop the smooth scroll to #join mid-way, so on desktop the event waits for
    // the Lenis glide (about 1.4s, index.js). Phones scroll instantly.
    let navigateTimer = 0;
    const openJoin = () => {
        window.dispatchEvent(new CustomEvent('join:open'));
        // Back to the resting button, so the next press works once the form is closed.
        leaving = false;
        gsap.to(button, { scale: 1, duration: 0.25, ease: 'power3.out', overwrite: 'auto' });
        label.textContent = text;
    };
    const SCROLL_WAIT_MS = 1600;
    listen(button, 'click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (leaving) return;
        leaving = true;

        // A touch tap fires pointerleave (spring back) just before click: stop it so the press sequence owns scale.
        gsap.killTweensOf(button, 'scale');
        gsap.timeline()
            .to(button, { scale: 0.95, duration: 0.08, ease: 'power2.out' })
            .to(button, { scale: 1.04, duration: 0.25, ease: 'back.out(3)' });
        bursts.forEach((burst, i) =>
            gsap.fromTo(burst, { scale: 0.5, opacity: 0.85 }, { scale: 3.2 + i * 1.1, opacity: 0, duration: 0.7, delay: i * 0.08, ease: 'power2.out' }),
        );
        setLabel("Let's go", 0.35);
        const wait = window.matchMedia('(min-width: 1024px)').matches ? SCROLL_WAIT_MS : 400;
        navigateTimer = window.setTimeout(openJoin, wait);
    });

    // A page restored from the back-forward cache must be clickable again.
    listen(window, 'pageshow', (event) => {
        if (!event.persisted) return;
        clearTimeout(navigateTimer);
        leaving = false;
        pressed = false;
        // Tweens frozen mid-run by the cache would resume and undo the reset, so kill them first.
        scrambleTween?.kill();
        gsap.killTweensOf([button, label, arrow, ...bursts].filter(Boolean));
        gsap.set(button, { scale: 1 });
        if (arrow) gsap.set(arrow, { x: 0 });
        gsap.set(bursts, { opacity: 0 });
        label.textContent = text;
    });

    return () => {
        stopMeters();
        scrambleTween?.kill();
        gsap.killTweensOf([button, label, arrow, ...bursts].filter(Boolean));
        clearTimeout(navigateTimer);
        clearTimeout(scrollTimer);
        sonar.kill();
        observer.disconnect();
        sizing?.disconnect();
        undo.splice(0).forEach((remove) => remove());
    };
}
