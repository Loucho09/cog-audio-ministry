/**
 * Page scroll lock for overlays (join sheet, mobile menu). Counted, so two overlays can lock and unlock in any order.
 *
 * - overflow: hidden on <html> and <body>. The body class "overflow-hidden" also pauses Lenis on desktop
 *   (resources/js/home/index.js watches it).
 * - Remembers the scroll position and restores it on the last unlock, so the page never jumps to the top.
 * - Optionally marks every other child of <body> inert while locked, so focus and screen readers stay in the overlay.
 *
 * lockScroll() returns a numeric token (a number, so it survives Alpine's reactive proxies); unlockScroll(token)
 * releases only that lock and the elements it made inert. Elements already inert (by an earlier lock or the page)
 * are left alone, so they are never un-inerted by a lock that did not set them.
 */
let nextId = 1;
const locks = new Map(); // token -> elements this lock made inert
let savedY = 0;

export function lockScroll({ keep = null } = {}) {
    if (locks.size === 0) {
        savedY = window.scrollY;
        // Keep the width the scrollbar takes, so the page does not shift sideways when the lock starts.
        const scrollbar = window.innerWidth - document.documentElement.clientWidth;
        document.documentElement.style.overflow = 'hidden';
        if (scrollbar > 0) document.documentElement.style.paddingRight = `${scrollbar}px`;
        document.body.classList.add('overflow-hidden');
    }
    const inerted = [];
    if (keep) {
        [...document.body.children].forEach((el) => {
            if (el === keep || el.contains(keep) || el.inert || el.tagName === 'SCRIPT' || el.tagName === 'TEMPLATE') return;
            // A guide's card (walkthrough.js) stays usable while it shows a sheet.
            if (el.hasAttribute?.('data-walkthrough-layer')) return;
            el.inert = true;
            inerted.push(el);
        });
    }
    const token = nextId++;
    locks.set(token, inerted);
    return token;
}

export function unlockScroll(token) {
    if (!locks.has(token)) return;
    locks.get(token).forEach((el) => (el.inert = false));
    locks.delete(token);
    if (locks.size > 0) return;
    document.documentElement.style.overflow = '';
    document.documentElement.style.paddingRight = '';
    document.body.classList.remove('overflow-hidden');
    if (Math.abs(window.scrollY - savedY) > 1) window.scrollTo({ top: savedY, behavior: 'instant' });
}
