/**
 * V14 app motion helpers (brain/Decisions/app-redesign-v14-mix.md). Hand-written, no package.
 *
 * Count-up: [data-count-up="42"] (with optional data-decimals) counts its visible text from 0 to the value once, the first
 * time it is on screen, then puts the server text back. The real number is always in the HTML. Reduced motion: no-op.
 *
 * Page entrance: [data-enter] items fade up with a stagger (CSS in resources/css/app.css, so content still appears if this
 * script fails). Here we only mark each item data-entered when its animation ends, so it never replays (e.g. after x-show).
 */
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function countUp(element) {
    const end = Number(element.dataset.countUp);
    if (!Number.isFinite(end) || end === 0) return;

    const decimals = Math.max(0, Math.min(4, Number(element.dataset.decimals) || 0));
    const format = new Intl.NumberFormat('en', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    const finalText = element.textContent;
    const duration = 900;
    const start = performance.now();

    const step = (now) => {
        const t = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - t, 3);
        element.textContent = t < 1 ? format.format(end * eased) : finalText;
        if (t < 1) requestAnimationFrame(step);
    };

    requestAnimationFrame(step);
}

export function initCountUp() {
    const items = Array.from(document.querySelectorAll('[data-count-up]'));
    if (items.length === 0 || reducedMotion()) return;

    if (!('IntersectionObserver' in window)) {
        items.forEach(countUp);
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            observer.unobserve(entry.target);
            countUp(entry.target);
        });
    }, { threshold: 0.4 });

    items.forEach((element) => observer.observe(element));
}

export function initPageEnter() {
    document.querySelectorAll('[data-enter]').forEach((element) => {
        if (reducedMotion()) {
            element.setAttribute('data-entered', '');
            return;
        }
        const done = (event) => {
            if (event.target !== element) return;
            element.setAttribute('data-entered', '');
            element.removeEventListener('animationend', done);
        };
        element.addEventListener('animationend', done);
    });
}
