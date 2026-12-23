/**
 * One entrance per [data-imm-enter] section on the inner public pages ([data-enter] is the app's own, app-motion.css) (styles: "Inner page entrances" in immersive.css).
 * The hidden start state comes from the observer's own first report, and only for a section still below the screen:
 * no JS, reduced motion, no IntersectionObserver or an observer that never fires leave everything visible.
 */
export function initEntrances(doc = document, win = window) {
    const sections = doc.querySelectorAll('[data-imm-enter]');
    if (!sections.length || !win.IntersectionObserver || win.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const io = new win.IntersectionObserver((entries) => {
        entries.forEach(({ target, isIntersecting, boundingClientRect }) => {
            if (isIntersecting) {
                io.unobserve(target);
                target.classList.replace('imm-await', 'imm-in'); // no-op for a section that was never hidden
            } else if (boundingClientRect.top >= win.innerHeight) {
                target.classList.add('imm-await');
            }
        });
    });

    sections.forEach((section) => io.observe(section));
}

/** The login header has no ground at the top of the page; it turns solid once content scrolls under it. */
export function initScrollBar(doc = document, win = window) {
    const bar = doc.querySelector('[data-imm-bar-scroll]');
    if (!bar) return;

    const sync = () => bar.classList.toggle('imm-solid-bar', win.scrollY > 0);
    win.addEventListener('scroll', sync, { passive: true });
    sync();
}
