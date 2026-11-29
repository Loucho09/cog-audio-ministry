/**
 * Hero: title reveal, the 3D desk, the chapter scroll story (desktop), the CSS console and the Join us button.
 * Specs: brain/Features/hero-console-story.md, brain/Features/hero-css-console.md.
 *
 * - Visual below 1024px: the CSS console only (hero-console.js). No 3D, no pin, no chapters: one screen.
 * - Title: the visible copy (wordmark, tagline, verse, CTAs) rises in. The sr-only h1 is never hidden or split, so it
 *   stays readable for screen readers.
 * - 3D (desktop, 1024px and up with a fine pointer): a dynamic import after load, idle and the first interaction (or
 *   2.5s). Gated by canRun3D() and an FPS check over the first second of drawing (startDesk). The CSS console shows
 *   first; the canvas fades in over it when the check passes (.is-3d). When the desk cannot run (reduced motion,
 *   save-data, low memory, software GPU, failed check, lost context) the console stays.
 * - Idle (always, subtle): the desk comes up to a low standby, meters play a fake signal, faders drift, the camera
 *   drifts slowly; on fine pointers the desk tilts up to 3.5 degrees toward the cursor.
 * - Story (desktop, reduced motion off): the hero pins for five screens (400vh) whether the live desk is up or the CSS
 *   console is showing. Silence (headline) -> Scene 01 Power on -> 02 The fader (PASTOR) -> 03 The mix -> 04 The room
 *   (dock back), then it unpins into About. On the CSS console the same timeline drives story.* values that
 *   hero-console.js reads (dim -> lit, PASTOR fader rises, meters come alive, full level). Scene windows never overlap:
 *   each line is fully out before the next one starts.
 * - The 3D desk is switched off (DESK_3D below): the CSS console is the visual everywhere.
 * - Context loss: on webglcontextlost the console comes back and drawing stops. A restored context is not rebuilt.
 * - A desk that failed, was lost or errored is never started again on this page (deskFailed).
 * - GLB: if the server rendered data-glb (only when public/models/dlive.glb exists), the model replaces the
 *   procedural desk. Only Meshopt is decoded (no Draco or KTX2 decoder files are shipped).
 *
 * Reduced motion never reaches this file (app.js checks first): the static console and the static page remain.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { desktopMotion } from './effects';
import { initHeroConsole } from './hero-console';
import { initJoinButton } from './join-button';

/**
 * The 3D desk is off on desktop for now: its camera could not be matched to the CSS console framing (low, close shot down
 * the fader bay), so the swap was not a pure crossfade. All 3D code stays in place; set this to true to bring it back.
 */
const DESK_3D = false;
const SOFTWARE_RENDERER = /swiftshader|llvmpipe|software|basic render/i;
const STANDBY = 0.92; // desk power before chapter 1: dim LEDs and screens, meters still moving
const MIN_FPS = 45; // the live desk must reach this over its first second of rendering, or the console stays
const MIN_MEMORY_GB = 4; // navigator.deviceMemory, where the browser reports it (Safari and Firefox do not)
// Every query the desk's tier depends on. Crossing one tears the desk down and re-checks the device (reduced motion
// switching on stops a live desk at once).
const BREAKPOINTS = ['(min-width: 1024px)', '(pointer: fine)', '(prefers-reduced-motion: reduce)'];
/** Dev-only override: ?force3d=1 on a page rendered with APP_ENV=local (hero.blade.php sets data-dev-3d). */
function forced(host) {
    return host.hasAttribute('data-dev-3d') && new URLSearchParams(window.location.search).get('force3d') === '1';
}

/**
 * 'none' (no WebGL2 context), 'software' (a software renderer such as SwiftShader) or 'hardware'.
 * Hidden renderer names count as hardware.
 */
function probeGpu() {
    try {
        const gl = document.createElement('canvas').getContext('webgl2');
        if (!gl) return 'none';
        const info = gl.getExtension('WEBGL_debug_renderer_info');
        const name = String(info ? gl.getParameter(info.UNMASKED_RENDERER_WEBGL) : '');
        gl.getExtension('WEBGL_lose_context')?.loseContext();
        return SOFTWARE_RENDERER.test(name) ? 'software' : 'hardware';
    } catch {
        return 'none';
    }
}

/**
 * Whether this device gets the live desk: the console stays and three.js is never requested otherwise. These checks
 * run before the chunk loads. The FPS gate runs once the desk is drawing (see startDesk).
 * Desktop only: 1024px and up with a fine pointer and 5+ cores. Never below 1024px (the CSS console is the visual
 * there). No reduced motion, no save-data, WebGL2 on a hardware renderer, deviceMemory >= 4 where reported.
 * Returns the tier ('desktop') or false.
 */
function canRun3D(host) {
    const matches = (query) => window.matchMedia(query).matches;
    if (!matches('(min-width: 1024px)')) return false;
    if (matches('(prefers-reduced-motion: reduce)')) return false;
    if (navigator.connection?.saveData) return false;
    const override = forced(host);
    if (navigator.deviceMemory !== undefined && navigator.deviceMemory < MIN_MEMORY_GB && !override) return false;
    if (!desktopMotion() && !override) return false;
    if ((navigator.hardwareConcurrency || 0) < 5 && !override) return false;
    const gpu = probeGpu();
    if (gpu === 'none') return false;
    return gpu === 'hardware' || override ? 'desktop' : false;
}

/**
 * Resolves after load and browser idle, then at the first interaction or after 2.5s, whichever comes first.
 * Three.js never competes with first paint or with the reader's first scroll or tap.
 */
function afterIdleAndInteraction() {
    const loaded = new Promise((resolve) => {
        if (document.readyState === 'complete') resolve();
        else window.addEventListener('load', () => resolve(), { once: true });
    });
    const idle = () =>
        new Promise((resolve) => {
            if ('requestIdleCallback' in window) requestIdleCallback(() => resolve(), { timeout: 2500 });
            else setTimeout(resolve, 200);
        });
    // One controller removes all four interaction listeners when the race settles (the timeout may win first).
    const controller = new AbortController();
    const interaction = new Promise((resolve) => {
        ['pointerdown', 'keydown', 'touchstart', 'wheel'].forEach((type) =>
            window.addEventListener(type, () => resolve(), { once: true, passive: true, signal: controller.signal }),
        );
    });
    const timeout = new Promise((resolve) => setTimeout(resolve, 2500));
    return loaded
        .then(idle)
        .then(() => Promise.race([interaction, timeout]))
        .finally(() => controller.abort());
}

/** The hero copy is visible in the markup. JS hides it only here, then reveals it once the brand fonts are in. */
const FONT_WAIT_MS = 1500; // if the fonts are slow, the copy still appears after this

function initTitle(hero) {
    const title = hero.querySelector('[data-hero-title]');
    const content = hero.querySelector('[data-hero-content]');
    const cta = hero.querySelector('[data-hero-cta]');
    if (!title) return;

    // The sr-only h1 (the full name as text) is left alone: no hiding, no splitting. The visible wordmark is part of
    // the copy that rises in.
    const all = [...(content ? Array.from(content.children) : []), cta].filter((el) => el && el !== title);
    if (all.length === 0) return;
    const rise = { y: 0, autoAlpha: 1, duration: 0.7, stagger: 0.06, ease: 'power3.out', clearProps: 'transform', immediateRender: false };
    const fontsReady = Promise.race([
        // Only the faces the first screen shows (all preloaded in the layout), not every font the page will ever use.
        document.fonts
            ? Promise.all(['800 1em Montserrat', '400 1em Allison', '600 1em "Schibsted Grotesk"', '400 1em "JetBrains Mono"'].map((face) => document.fonts.load(face)))
            : Promise.resolve(),
        new Promise((resolve) => setTimeout(resolve, FONT_WAIT_MS)),
    ]);

    // Hidden by JS only now, shown again once the fonts are in (or after FONT_WAIT_MS).
    gsap.set(all, { autoAlpha: 0, y: 28 });
    fontsReady.then(() => gsap.fromTo(all, { autoAlpha: 0, y: 28 }, rise));
}

/** The story is desktop only: below 1024px there is no pin and no chapters (one screen). */
const STORY_LAYOUTS = [{ query: '(min-width: 1024px)', pin: '+=400%', split: true }];
const MOTION = '(prefers-reduced-motion: no-preference)'; // reduced motion: no pin, the static hero stays
/** Timeline length in seconds (the last hold ends at 10). Scroll progress times this gives the timeline second. */
const STORY_SECONDS = 10;
/** The dock (volunteers pill + CTA row): fades out at CTA_OUT.at, back at CTA_IN.at. Inert from fully hidden until fully shown. */
const CTA_OUT = { at: 0.1, duration: 0.4 };
const CTA_IN = { at: 7.9, duration: 0.5 };
const CTA_HIDDEN_FROM = CTA_OUT.at + CTA_OUT.duration;
const CTA_SHOWN_AT = CTA_IN.at + CTA_IN.duration;
/** Scene windows (timeline seconds). Each scene is fully out before the next one starts: no two lines are ever visible together. */
const SCENE_IN = [0.6, 2.6, 4.6, 6.6];
const SCENE_OUT = [2.0, 4.0, 6.0]; // the last scene stays until the unpin
const SCENE_HIDE = 0.55; // a scene's panel is hidden this long after its out starts (its words are gone by then)
const FADE = 0.3;

const THEME_TWEEN = 0.4; // seconds: the 3D look and the hero colours change together (console-scene.js setTheme)

/**
 * One layout's scroll story: the pin, the copy and the values the console (story) reads. The scene lines split with
 * SplitText (masked rise); without it they fade up. The dock fades out during scenes 1-3 and returns at scene 4 (inert
 * while hidden). Every tween is a fromTo with explicit autoAlpha and no immediate render, so the state at any scroll
 * position (fast scroll, scroll-back, a refresh while scrolled) comes from the timeline alone, never from a captured value.
 */
function buildStory({ hero, story, panels, dock, split, pin, SplitText }) {
    const [head, ...chapters] = panels;
    const masked = Boolean(split && SplitText);
    const parts = new Map(
        chapters.map((panel) => {
            const line = panel.querySelector('[data-hero-line]');
            const extras = Array.from(panel.children).filter((el) => el !== line);
            if (!masked) return [panel, { words: [line], extras, masked: false }];
            const lines = SplitText.create(line, { type: 'lines,words', mask: 'lines', linesClass: 'split-line' });
            lines.masks?.forEach((mask) => mask.classList.add('split-word-mask'));
            return [panel, { words: lines.words, extras, masked: true }];
        }),
    );

    const setInert = (progress) => {
        const t = progress * STORY_SECONDS;
        if (dock) dock.inert = t >= CTA_HIDDEN_FROM && t < CTA_SHOWN_AT;
    };
    const tl = gsap.timeline({
        defaults: { ease: 'none' },
        scrollTrigger: {
            trigger: hero,
            start: 'top top',
            end: pin,
            scrub: 1,
            pin: true,
            pinSpacing: true,
            pinReparent: false,
            anticipatePin: 1,
            invalidateOnRefresh: true,
            refreshPriority: 1,
            // While the dock is faded out it must not be clickable or focusable. It is never inert at the top.
            onUpdate: (self) => setInert(self.progress),
            onRefresh: (self) => setInert(self.progress),
            onLeaveBack: () => setInert(0),
        },
    });

    // A scene's panel is shown only inside its window (see enforce below), never by a tween of its own. Its label and
    // lead fade, its words rise in and out inside the window.
    const enter = (panel, at) => {
        const { words, extras, masked: isMasked } = parts.get(panel);
        tl.fromTo(extras, { autoAlpha: 0, y: 12 }, { autoAlpha: 1, y: 0, duration: FADE, ease: 'power2.out', immediateRender: false }, at);
        if (isMasked) {
            tl.fromTo(words, { yPercent: 110 }, { yPercent: 0, duration: 0.5, stagger: 0.04, ease: 'power3.out', immediateRender: false }, at + 0.05);
        } else {
            tl.fromTo(words, { autoAlpha: 0, y: 12 }, { autoAlpha: 1, y: 0, duration: 0.5, ease: 'power2.out', immediateRender: false }, at + 0.05);
        }
    };
    const exit = (panel, at) => {
        const { words, extras, masked: isMasked } = parts.get(panel);
        if (isMasked) tl.fromTo(words, { yPercent: 0 }, { yPercent: -110, duration: 0.3, stagger: 0.02, ease: 'power2.in', immediateRender: false }, at);
        else tl.fromTo(words, { autoAlpha: 1, y: 0 }, { autoAlpha: 0, y: -12, duration: 0.3, ease: 'power2.in', immediateRender: false }, at);
        tl.fromTo(extras, { autoAlpha: 1 }, { autoAlpha: 0, duration: FADE, immediateRender: false }, at);
    };
    const move = (prop, from, to, at, duration) =>
        tl.fromTo(story, { [prop]: from }, { [prop]: to, duration, immediateRender: false }, at);

    const [power, fader, mix, room] = chapters;
    story.on = true;
    story.power = STANDBY;

    // Silence -> Scene 01: the headline and the dock leave (fully gone by 0.5), then the console powers on.
    tl.fromTo(head, { autoAlpha: 1, y: 0 }, { autoAlpha: 0, y: -24, duration: CTA_OUT.duration, ease: 'power2.in', immediateRender: false }, CTA_OUT.at);
    tl.fromTo(dock, { autoAlpha: 1, y: 0 }, { autoAlpha: 0, y: -24, duration: CTA_OUT.duration, ease: 'power2.in', immediateRender: false }, CTA_OUT.at);
    move('power', STANDBY, 1, 0.7, 1.6); // dim -> lit (CSS console), desk power (3D)
    move('boot', 0, 1, 0.9, 1.8);
    move('shot', 0, 1, 0.5, 1.7);
    enter(power, SCENE_IN[0]);
    exit(power, SCENE_OUT[0]);

    // Scene 02 The fader: PASTOR's fader rises.
    move('shot', 1, 2, 2.4, 1.3);
    move('pastor', 0, 1, 2.7, 1.2);
    enter(fader, SCENE_IN[1]);
    exit(fader, SCENE_OUT[1]);

    // Scene 03 The mix: the other channels' meters come alive.
    move('shot', 2, 3, 4.1, 0.8);
    move('shot', 3, 4, 4.9, 1.2);
    move('mix', 0, 1, 4.7, 1.3);
    enter(mix, SCENE_IN[2]);
    exit(mix, SCENE_OUT[2]);

    // Scene 04 The room: full level on the scene screen, the last line and the dock return, then the hero unpins.
    move('shot', 4, 5, 6.5, 1.3);
    move('room', 0, 1, 6.7, 1.0);
    enter(room, SCENE_IN[3]);
    tl.fromTo(dock, { autoAlpha: 0, y: 16 }, { autoAlpha: 1, y: 0, duration: CTA_IN.duration, ease: 'power2.out', immediateRender: false }, CTA_IN.at);

    tl.to({}, { duration: 1.1 }, 8.9); // a short hold before the unpin

    // Who is on screen at a timeline second. The windows never overlap (each scene is fully out before the next starts),
    // and the last scene stays until the unpin. enforce() runs on every timeline render, scrubbed forwards, backwards or
    // in one jump, and writes a panel only when its state changes. So no tween state can leave two scenes visible, and
    // the headline (wordmark included) is back at full opacity at the top. Tweens cover the motion inside each window.
    const windows = new Map([
        [power, [SCENE_IN[0], SCENE_OUT[0] + SCENE_HIDE]],
        [fader, [SCENE_IN[1], SCENE_OUT[1] + SCENE_HIDE]],
        [mix, [SCENE_IN[2], SCENE_OUT[2] + SCENE_HIDE]],
        [room, [SCENE_IN[3], Infinity]],
    ]);
    const shown = new Map(); // element -> the state last written (no write while it is unchanged)
    const setShown = (el, on) => {
        if (!el || shown.get(el) === on) return;
        shown.set(el, on);
        gsap.set(el, { autoAlpha: on ? 1 : 0 });
    };
    const enforce = (t) => {
        windows.forEach(([from, to], panel) => setShown(panel, t >= from && t < to));
        // Headline: fully visible before scene 1 starts, gone from the time it has faded out (its own tween runs between).
        if (t < CTA_OUT.at) setShown(head, true);
        else if (t >= CTA_OUT.at + CTA_OUT.duration) setShown(head, false);
        // Dock: visible before it fades out and again once it fades back in; hidden in between (its tweens run at the edges).
        if (dock) {
            if (t < CTA_OUT.at || t >= CTA_SHOWN_AT) setShown(dock, true);
            else if (t >= CTA_HIDDEN_FROM && t < CTA_IN.at) setShown(dock, false);
        }
    };
    tl.eventCallback('onUpdate', () => enforce(tl.time()));

    // Scroll may land mid-story (a breakpoint crossing rebuilds it): apply the current position now, not after the next scroll.
    tl.scrollTrigger?.update();
    enforce(tl.time());
    return () => {
        if (dock) dock.inert = false;
        // The chapter panels go back to their CSS state (hidden on desktop until the story shows them).
        chapters.forEach((panel) => gsap.set(panel, { clearProps: 'opacity,visibility' }));
        // The reverted story must not leave values behind: the console and the live desk read these every frame.
        Object.assign(story, { on: false, power: 0, boot: 0, shot: 0, pastor: 0, mix: 0, room: 0 });
    };
}

/**
 * The pinned chapter story (desktop, motion allowed), on the live desk or the CSS console. start() builds it, stop() kills
 * it. The timeline is built per layout (gsap.matchMedia rebuilds it when a breakpoint is crossed). SplitText is loaded
 * only for a desktop-wide window, so phones and tablets never download it. refreshPriority keeps the hero pin measured
 * before every trigger below it.
 */
function createStory(hero, story, ctx) {
    const panels = Array.from(hero.querySelectorAll('[data-hero-panel]'));
    // The story animates the dock (the CTA row's wrapper), never the CTA itself: the title reveal owns the CTA's own opacity.
    const dock = hero.querySelector('[data-hero-dock]');
    let mm = null;
    let token = 0; // bumped by stop(): a start() that was waiting on a download gives up
    let SplitText = null;

    const start = async () => {
        if (mm || !dock || panels.length < 5) return;
        // The reader already scrolled past the top: pinning now would shift the page under them. No story then.
        if (window.scrollY > 80) return;
        const mine = ++token;
        if (!SplitText && window.matchMedia('(min-width: 1024px)').matches) {
            ({ SplitText } = await import('gsap/SplitText'));
            gsap.registerPlugin(SplitText);
        }
        // Split only once the brand fonts are in, so the masked lines break where the reader sees them.
        await document.fonts?.ready;
        if (mine !== token || mm) return; // stopped (or already built) meanwhile

        ctx.add(() => {
            mm = gsap.matchMedia();
            STORY_LAYOUTS.forEach((layout) => {
                mm.add(`${layout.query} and ${MOTION}`, () =>
                    buildStory({ hero, story, panels, dock, split: layout.split, pin: layout.pin, SplitText }),
                );
            });
        });
        ScrollTrigger.sort();
        ScrollTrigger.refresh();
    };

    const stop = () => {
        token += 1;
        if (!mm) return;
        mm.revert(); // kills the pin and the timeline, undoes the tweens, runs the cleanup in buildStory
        mm = null;
        // Never leave the dock hidden or inert once the story is gone.
        if (dock) dock.inert = false;
        gsap.set([panels[0], dock].filter(Boolean), { autoAlpha: 1, y: 0, clearProps: 'transform' });
        ScrollTrigger.refresh();
    };

    return { start, stop };
}

/** Statuses that mean this device cannot run the desk: it is never started again on this page. */
const FAILED_STATUSES = ['failed', 'lost', 'error'];
let deskFailed = false;

const CHECK_TIMEOUT_MS = 8000; // the desk must pass the FPS check within this much visible time, or the console stays
const CHECK_GRACE_MS = 250; // after frame 3, shader compile hitches are not counted

/**
 * Starts one live desk on the current canvas at the given tier. Returns a handle:
 * - handle.teardown(status) stops the loop, observers and listeners, disposes the scene (GPU objects first, then the
 *   WebGL context), swaps in a fresh canvas (a released context cannot be reused), hides the loader, removes is-3d
 *   and resets the desk3d data attributes. `status` is what the stage reports afterwards ('poster' by default).
 * - handle.dead is true once the desk has ended (teardown, failed check, timeout, context loss, error).
 * - handle.tier is the tier it was started with.
 *
 * FPS gate (every tier), measured on rendered frames only:
 * - Frames 1 and 2 are ignored (shader upload and first-frame warm-up).
 * - From frame 3, a 250ms grace period is skipped (shader compile hitches are not counted).
 * - Then a 1000 ms window: each rendered frame is counted; fps = counted frames / elapsed seconds.
 * - Below MIN_FPS the desk is torn down and the console stays.
 * - Paused frames (hero off-screen, tab hidden) are not counted, and the check restarts when the desk is back on screen.
 * - Hard timeout: 8s of visible time without a pass tears the desk down to the poster and hides the loader.
 * - The canvas stays hidden while the check runs; the crossfade starts when the check passes.
 * - The phone tier is capped at 30fps only after the check passes (the check itself runs uncapped).
 * Dev override (?force3d=1 on APP_ENV=local): measured and logged but never fails.
 */
function startDesk(hero, host, loader, story, tier) {
    const canvas = host.querySelector('canvas');
    const override = forced(host);
    const handle = { dead: false, tier, teardown: () => {}, setTheme: () => {} };

    let stopped = false;
    let scene = null;
    handle.setTheme = (dark) => scene?.setTheme(dark, THEME_TWEEN);
    let tick = null;
    let introTl = null;
    let timeout = 0;
    let visible = true;
    let intersection = null;
    let resize = null;
    const listeners = [];
    const listen = (target, type, handler, options) => {
        target.addEventListener(type, handler, options);
        listeners.push(() => target.removeEventListener(type, handler, options));
    };
    const check = { status: 'measuring', seen: 0, count: 0, since: 0, grace: 0, fps: 0 };
    const resetCheck = () => {
        check.seen = 0;
        check.count = 0;
        check.since = 0;
        check.grace = 0;
    };

    // Stops drawing and releases observers, listeners and timers. Used at teardown.
    const stopRendering = () => {
        if (tick) gsap.ticker.remove(tick);
        tick = null;
        clearTimeout(timeout);
        intersection?.disconnect();
        resize?.disconnect();
        intersection = null;
        resize = null;
        listeners.splice(0).forEach((remove) => remove());
    };

    const teardown = (status = 'poster') => {
        if (handle.dead) return;
        handle.dead = true;
        stopped = true;
        if (FAILED_STATUSES.includes(status)) deskFailed = true;
        introTl?.kill();
        stopRendering();
        scene?.dispose(); // GPU objects, then the WebGL context (console-scene.js)
        scene = null;
        // A released context cannot be reused: the next desk on this stage gets a fresh canvas element.
        const old = host.querySelector('canvas');
        old?.replaceWith(old.cloneNode(false));
        hero.classList.remove('is-3d');
        if (loader) loader.hidden = true;
        delete hero.dataset.desk3dFps;
        delete hero.dataset.desk3dTier;
        hero.dataset.desk3dStatus = status;
    };
    handle.teardown = teardown;

    // Gives up on a check that never passes (slow import, a GPU that never gets to the threshold, a stuck frame loop).
    // Time while the hero is off-screen does not count: the check is paused then, so the timer waits too.
    const onTimeout = () => {
        if (handle.dead || check.status === 'passed') return;
        if (!visible || document.hidden) {
            timeout = setTimeout(onTimeout, 1000);
            return;
        }
        teardown('failed');
    };
    timeout = setTimeout(onTimeout, CHECK_TIMEOUT_MS);

    const start = async () => {
        const bar = loader?.querySelector('[data-hero-meter]');
        const load = { value: 0 };
        const showLoad = (value) => {
            load.value = Math.max(load.value, value);
            if (bar) gsap.set(bar, { scaleX: load.value });
        };

        hero.dataset.desk3dTier = tier;
        hero.dataset.desk3dStatus = 'loading';
        if (loader) loader.hidden = false;
        showLoad(0.1);

        try {
            // three.js and the scene are requested only here: after first paint, idle, and the checks above.
            const { createConsoleScene } = await import('./console-scene');
            if (stopped) return;
            showLoad(0.2);
            scene = createConsoleScene(canvas, { quality: tier, glbUrl: host.dataset.glb || null, onProgress: showLoad });
            // A failed GLB keeps the procedural desk, so the error is swallowed here on purpose.
            await scene.ready.catch(() => {});
        } catch {
            // No WebGL, or the chunk failed to load: the console stays.
            teardown('error');
            return;
        }
        if (stopped || !scene) return;
        const live = scene;
        showLoad(0.95);

        // Context loss: the console comes back and nothing is rebuilt (the desk is re-checked on the next breakpoint).
        listen(canvas, 'webglcontextlost', (event) => {
            event.preventDefault();
            teardown('lost');
        });

        intersection = new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            // The loader goes with the desk: hidden while the hero is off-screen, back while it is still loading.
            if (loader && check.status !== 'passed') loader.hidden = !visible;
        });
        intersection.observe(hero);
        resize = new ResizeObserver(() => live.resize());
        resize.observe(canvas);

        if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            listen(
                window,
                'pointermove',
                (event) => {
                    if (!visible) return; // hero off-screen: no tilt, no state writes
                    live.state.pointerX = (event.clientX / window.innerWidth - 0.5) * 2;
                    live.state.pointerY = -(event.clientY / window.innerHeight - 0.5) * 2;
                },
                { passive: true },
            );
        }

        // Load-in: the desk comes up to standby after the crossfade; the story (scroll) takes it from there.
        const intro = { power: 0 };
        let lastFrame = 0;
        const reveal = () => {
            clearTimeout(timeout);
            hero.classList.add('is-3d');
            showLoad(1);
            const tl = (introTl = gsap.timeline());
            if (loader) tl.to(loader, { autoAlpha: 0, duration: 0.6, ease: 'power2.out', onComplete: () => (loader.hidden = true) }, 0.2);
            tl.to(live.state, { intro: 1, duration: 2.6, ease: 'power3.out' }, 0).to(intro, { power: STANDBY, duration: 2.2, ease: 'power2.inOut' }, 0.3);
        };

        const measure = (now) => {
            check.seen += 1;
            if (check.seen < 3) return; // frames 1 and 2: warm-up, ignored
            if (check.seen === 3) {
                check.grace = now + CHECK_GRACE_MS;
                return;
            }
            if (now < check.grace) return;
            if (check.since === 0) {
                check.since = now; // the 1s window starts at the first frame after the grace period
                return;
            }
            check.count += 1;
            const elapsed = now - check.since;
            if (elapsed < 1000) return;
            check.fps = (check.count * 1000) / elapsed;
            hero.dataset.desk3dFps = check.fps.toFixed(1);
            if (check.fps >= MIN_FPS || override) {
                check.status = 'passed';
                hero.dataset.desk3dStatus = 'live';
                reveal();
            } else {
                check.status = 'failed';
            }
        };

        tick = (time) => {
            if (!visible || document.hidden) {
                // Paused: a check in progress restarts when the desk is back on screen.
                if (check.status === 'measuring') resetCheck();
                return;
            }
            if (check.status === 'measuring') {
                measure(performance.now());
                if (check.status === 'failed') {
                    queueMicrotask(() => teardown('failed')); // not from inside the ticker's own loop
                    return;
                }
            }
            if (tier === 'light' && check.status === 'passed' && time - lastFrame < 1 / 30) return;
            lastFrame = time;
            live.state.power = Math.max(intro.power, story.power);
            live.state.boot = story.boot;
            live.state.shot = story.shot;
            live.state.pastor = story.pastor;
            live.state.mix = story.mix;
            live.render(time);
        };
        gsap.ticker.add(tick);
    };

    start().catch((error) => {
        console.error(error);
        teardown('error');
    });
    return handle;
}

/**
 * Owns the 3D desk for this hero. Waits for load, idle and the first interaction (afterIdleAndInteraction), then
 * starts a desk for the current device (canRun3D). Breakpoint changes (768px, 1024px, pointer) are coalesced into one
 * check per animation frame. A desk that is already running at the same tier is kept; a different tier (or no tier)
 * tears it down first. Returns the stop function (pagehide).
 */
function initStage(hero, story) {
    const host = hero.querySelector('[data-hero-stage]');
    const loader = hero.querySelector('[data-hero-loader]');
    if (!host?.querySelector('canvas')) return () => {};
    if (!DESK_3D) {
        // Off: no canvas, no blend layer, nothing downloaded. The CSS console is the visual.
        host.style.display = 'none';
        hero.dataset.desk3dStatus = 'off';
        return () => {};
    }

    let current = null;
    let armed = false;
    let stopped = false;
    let frame = 0;
    const mediaQueries = BREAKPOINTS.map((query) => window.matchMedia(query));
    const alive = () => Boolean(current && !current.dead);

    const reconcile = () => {
        frame = 0;
        if (stopped || !armed || deskFailed) return;
        const tier = canRun3D(host);
        if (alive() && current.tier === tier) return; // same tier: keep the desk running
        current?.teardown('poster');
        current = null;
        if (!tier) {
            hero.dataset.desk3dStatus = 'poster';
            return;
        }
        current = startDesk(hero, host, loader, story, tier);
    };
    const onBreakpoint = () => {
        if (frame || stopped) return;
        frame = requestAnimationFrame(reconcile);
    };

    // The live desk follows the theme: its lights, environment and bloom tween, its ground snaps (console-scene.js).
    const onTheme = (event) => current?.setTheme(Boolean(event.detail?.dark));

    hero.dataset.desk3dStatus = 'waiting';
    mediaQueries.forEach((mq) => mq.addEventListener('change', onBreakpoint));
    window.addEventListener('theme-change', onTheme);
    afterIdleAndInteraction().then(() => {
        armed = true;
        reconcile();
    });

    return () => {
        stopped = true;
        cancelAnimationFrame(frame);
        mediaQueries.forEach((mq) => mq.removeEventListener('change', onBreakpoint));
        window.removeEventListener('theme-change', onTheme);
        current?.teardown('poster');
        current = null;
    };
}

/**
 * Returns the teardown for the 3D stage and the console driver. The title and story live in the caller's gsap
 * context; the Join us button's teardown goes into `disposers` (released on a real unload).
 */
export function initHero(hero, ctx, disposers = []) {
    const story = { on: false, power: 0, boot: 0, shot: 0, pastor: 0, mix: 0, room: 0 };
    initTitle(hero);
    // The story runs on the live desk or on the CSS console alike (matchMedia inside: desktop and motion allowed only).
    const chapters = createStory(hero, story, ctx);
    chapters.start().catch((error) => console.error(error));
    const join = hero.querySelector('[data-join-cta]');
    // The button lives until a real unload (it must keep working after a back-forward cache restore).
    if (join) disposers.push(initJoinButton(join));
    const stopConsole = initHeroConsole(hero, story);
    const stopStage = initStage(hero, story);
    return () => {
        chapters.stop();
        stopConsole();
        stopStage();
    };
}
