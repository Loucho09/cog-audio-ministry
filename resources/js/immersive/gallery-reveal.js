/**
 * The gallery frames wipe in once when the grid enters view. The hidden start state is added here only, so the
 * server HTML, no-JS and reduced-motion visitors always see the photos.
 */
export function revealGallery(list, win = window) {
    if (!list || !win.IntersectionObserver || win.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const r = list.getBoundingClientRect();
    if (r.top < win.innerHeight && r.bottom > 0) return; // already on screen: hiding it now would blink

    list.classList.add('imm-await');
    const io = new win.IntersectionObserver(
        (entries) => {
            if (!entries.some((e) => e.isIntersecting)) return;
            io.disconnect();
            list.classList.replace('imm-await', 'imm-wipe');
        },
        { threshold: 0.25 },
    );
    io.observe(list);
}
