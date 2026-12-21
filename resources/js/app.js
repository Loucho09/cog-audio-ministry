

import Alpine from 'alpinejs';
import { initSubmitGuard } from './submit-guard';
import { initPageProgress } from './page-progress';
import { initReveal } from './reveal';
import { initNextService } from './home/next-service';
import joinForm from './join-form';
import equipmentScanner from './equipment-scanner';
import { lockScroll, unlockScroll } from './scroll-lock';
import { initLazyRoots } from './alpine-lazy';
import sheet from './sheet';
import addEvent from './add-event';
import serviceSpots from './service-spots';
import { selectionStore, rosterBoard, rosterPicker, rosterExport } from './roster-board';
import { initCountUp, initPageEnter } from './app-motion';
import { initPhonePush } from './phone-push';
import { initAndroidApp } from './android-app';
import { initArrivalCheck } from './arrival-check';
import { initWalkthrough } from './walkthrough';
import { initAdminLearn } from './admin-learn';

window.Alpine = Alpine;
Alpine.data('joinForm', joinForm);
Alpine.data('equipmentScanner', equipmentScanner);
// <x-sheet>: bottom sheet on phones, dialog on larger screens (V14 app pages).
Alpine.data('sheet', sheet);
// Week board "Add event" sheet (roster/board.blade.php).
Alpine.data('addEvent', addEvent);
// Week board "Spots" sheet for the regular services (empty week).
Alpine.data('serviceSpots', serviceSpots);
// Week board: selection for download (kept per branch in localStorage), picker, preview + download sheet.
Alpine.store('rosterSel', selectionStore());
Alpine.data('rosterBoard', rosterBoard);
Alpine.data('rosterPicker', rosterPicker);
Alpine.data('rosterExport', rosterExport);
// $scrollLock.lock() / .unlock(): shared page scroll lock for overlays (mobile menu; the join form imports it directly).
Alpine.magic('scrollLock', () => ({ lock: lockScroll, unlock: unlockScroll }));

Alpine.start();
// Big components below the first screen (marked data-alpine-lazy) are set up when the reader gets near them.
initLazyRoots(Alpine);

// Each init is isolated so one failure never breaks the others (e.g. leaves buttons or content stuck).
// Order matters: the submit guard's double-submit block must run before the progress bar's submit listener.
[initReveal, initSubmitGuard, initPageProgress, initNextService, initCountUp, initPageEnter, initPhonePush, initAndroidApp, initArrivalCheck, initWalkthrough, initAdminLearn].forEach((init) => {
    try {
        init();
    } catch (error) {
        console.error(error);
    }
});

// Immersive homepage (components/immersive): its own chunk; the three.js stage is a further chunk loaded after first paint.
const immersiveRoot = document.querySelector('[data-immersive]');
if (immersiveRoot) {
    import('./immersive/index')
        .then(({ initImmersive }) => initImmersive(immersiveRoot))
        .catch((error) => console.error(error));
}

// Login page background (layouts/guest, immersive variant): a small 2D canvas chunk, fetched after the form has painted.
const dustCanvas = document.querySelector('[data-imm-dust]');
if (dustCanvas) {
    const startDust = () =>
        import('./immersive/login-dust')
            .then(({ initLoginDust }) => initLoginDust(dustCanvas))
            .catch((error) => console.error(error));
    const idle = (fn) => ('requestIdleCallback' in window ? requestIdleCallback(fn, { timeout: 1200 }) : setTimeout(fn, 200));
    requestAnimationFrame(() => idle(startDust));
}

// Racket string password field (auth/login, security/setup/password): its own chunk. The card is x-ignore until the
// component is registered, then Alpine starts it. Without JS (or if this fails) the form posts normally.
document.querySelectorAll('[data-racket]').forEach((card) => {
    import('./immersive/racket-field')
        .then(({ default: racketField }) => {
            Alpine.data('racketField', racketField);
            delete card._x_ignore;
            Alpine.mutateDom(() => card.removeAttribute('x-ignore'));
            Alpine.initTree(card);
        })
        .catch((error) => console.error(error));
});

// Logout: the page fades out (300ms) before the post; the login card fades back in on load (immersive.css).
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !/\/logout$/.test(form.action) || form.dataset.leaving) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    event.preventDefault();
    form.dataset.leaving = '1';
    document.body.classList.add('rk-leaving');
    setTimeout(() => form.submit(), 300);
});

// The controllable hero console (resources/js/console): its own chunk, on every device and with reduced motion too (the
// controls work without motion). Fetched after the hero paints, so the hero text is never blocked.
const consoleRoot = document.querySelector('[data-console]');
if (consoleRoot) {
    const startConsole = () =>
        import('./console/index')
            .then(({ initConsole }) => initConsole(consoleRoot))
            .catch((error) => console.error(error));
    requestAnimationFrame(() => setTimeout(startConsole, 0));
}

// Training sound simulators (resources/views/training/lessons): their own small chunk, only on a lesson page that has one.
if (document.querySelector('[data-training-sim="sweep"], [data-training-sim="level"]')) {
    import('./training/index')
        .then(({ initTraining }) => initTraining())
        .catch((error) => console.error(error));
}

// Mixer simulator (training/simulator and training/guide): its own chunk, only on those pages. On a guided lesson the
// coach (resources/js/training/guide) gets the mixer handle to listen to its events.
const mixerRoot = document.querySelector('[data-mixer]');
if (mixerRoot) {
    import('./training/mixer/ui')
        .then(({ initMixer }) => {
            const mixer = initMixer(mixerRoot);
            const coach = document.querySelector('[data-guide]');
            if (coach) return import('./training/guide/ui').then(({ initGuide }) => initGuide(coach, mixer));
        })
        .catch((error) => console.error(error));
}

// Homepage motion layer (GSAP, Lenis, Three.js): its own chunk, fetched only on pages that opt in,
// and never with reduced motion. If it fails, the server-rendered page is already complete.
if (document.querySelector('[data-home-fx]') && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const startHome = () =>
        import('./home/index')
            .then(({ initHome }) => initHome())
            .catch((error) => console.error(error));

    // Desktop starts at once. Phones wait for the page to load and the browser to go idle, so the first paint
    // (the hero photo) is not competing with the motion code for the main thread.
    if (window.matchMedia('(min-width: 1024px) and (pointer: fine)').matches) {
        startHome();
    } else {
        const whenIdle = () => ('requestIdleCallback' in window ? requestIdleCallback(startHome, { timeout: 1500 }) : setTimeout(startHome, 300));
        if (document.readyState === 'complete') whenIdle();
        else window.addEventListener('load', whenIdle, { once: true });
    }
}
