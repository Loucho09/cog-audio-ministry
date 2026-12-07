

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
import { initCountUp, initPageEnter } from './app-motion';

window.Alpine = Alpine;
Alpine.data('joinForm', joinForm);
Alpine.data('equipmentScanner', equipmentScanner);
// <x-sheet>: bottom sheet on phones, dialog on larger screens (V14 app pages).
Alpine.data('sheet', sheet);
// $scrollLock.lock() / .unlock(): shared page scroll lock for overlays (mobile menu; the join form imports it directly).
Alpine.magic('scrollLock', () => ({ lock: lockScroll, unlock: unlockScroll }));

Alpine.start();
// Big components below the first screen (marked data-alpine-lazy) are set up when the reader gets near them.
initLazyRoots(Alpine);

// Each init is isolated so one failure never breaks the others (e.g. leaves buttons or content stuck).
// Order matters: the submit guard's double-submit block must run before the progress bar's submit listener.
[initReveal, initSubmitGuard, initPageProgress, initNextService, initCountUp, initPageEnter].forEach((init) => {
    try {
        init();
    } catch (error) {
        console.error(error);
    }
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

// Homepage cloud of light (three.js, resources/js/home/light-scene.js): its own chunk, fetched only on the homepage, never
// with reduced motion. If it fails, the server-rendered page is already complete.
const immersive = document.querySelector('[data-immersive]');
if (immersive && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const startScene = () =>
        import('./home/light-scene')
            .then(({ initLightScene }) => initLightScene(immersive))
            .catch((error) => console.error(error));

    // Desktop starts at once. Phones wait for the page to load and the browser to go idle, so the first paint
    // is not competing with the 3D code for the main thread.
    if (window.matchMedia('(min-width: 1024px) and (pointer: fine)').matches) {
        startScene();
    } else {
        const whenIdle = () => ('requestIdleCallback' in window ? requestIdleCallback(startScene, { timeout: 1500 }) : setTimeout(startScene, 300));
        if (document.readyState === 'complete') whenIdle();
        else window.addEventListener('load', whenIdle, { once: true });
    }
}
