/**
 * Lazy Alpine components. A big component far below the first screen (the homepage join form, the gallery viewer) is
 * marked `x-ignore data-alpine-lazy`, so Alpine.start() skips it and the first load stays light on phones. It is set up
 * the first time any of these happens:
 * - it comes within one screen of the viewport;
 * - the reader points at, focuses or clicks something inside it (capture phase, so the click itself still works);
 * - a window event named in the attribute fires (e.g. data-alpine-lazy="join:open"): set up, then the event is sent
 *   again so the component's own listener gets it;
 * - the URL asks for it: data-alpine-lazy-hash="#join" (the hash starts with it, on load or on hashchange) or
 *   data-alpine-lazy-param="role" (that query parameter is present on load). Other queries (utm, fbclid) never wake it.
 * Without JavaScript nothing changes: the markup is server-rendered either way.
 */
export function initLazyRoots(Alpine) {
    const roots = [...document.querySelectorAll('[data-alpine-lazy]')];
    if (roots.length === 0) return;

    const observer =
        'IntersectionObserver' in window
            ? new IntersectionObserver((entries) => entries.forEach((entry) => entry.isIntersecting && wake(entry.target)), {
                  rootMargin: '100% 0px 100% 0px',
              })
            : null;

    const wakers = new Map();
    function wake(el) {
        const stop = wakers.get(el);
        if (!stop) return;
        wakers.delete(el);
        stop();
        if (wakers.size === 0) observer?.disconnect();
        delete el._x_ignore;
        Alpine.mutateDom(() => el.removeAttribute('x-ignore'));
        Alpine.initTree(el);
    }

    const hashWants = (el) => Boolean(el.dataset.alpineLazyHash) && window.location.hash.startsWith(el.dataset.alpineLazyHash);
    const paramWants = (el) => Boolean(el.dataset.alpineLazyParam) && new URLSearchParams(window.location.search).has(el.dataset.alpineLazyParam);

    roots.forEach((el) => {
        const onTouch = () => wake(el);
        const touchTypes = ['pointerdown', 'focusin', 'click'];
        touchTypes.forEach((type) => el.addEventListener(type, onTouch, { capture: true }));

        const events = (el.dataset.alpineLazy || '').split(/\s+/).filter(Boolean);
        const onEvent = (event) => {
            wake(el);
            window.dispatchEvent(new CustomEvent(event.type, { detail: event.detail }));
        };
        events.forEach((type) => window.addEventListener(type, onEvent));

        // A link to the component's hash (e.g. #join?role=sound): set up, then replay the hashchange for its listener.
        const onHash = () => {
            if (!hashWants(el)) return;
            wake(el);
            window.dispatchEvent(new Event('hashchange'));
        };
        if (el.dataset.alpineLazyHash) window.addEventListener('hashchange', onHash);

        observer?.observe(el);
        wakers.set(el, () => {
            touchTypes.forEach((type) => el.removeEventListener(type, onTouch, { capture: true }));
            events.forEach((type) => window.removeEventListener(type, onEvent));
            window.removeEventListener('hashchange', onHash);
            observer?.unobserve(el);
        });
    });

    roots.forEach((el) => {
        if (!observer || hashWants(el) || paramWants(el)) wake(el);
    });
}
