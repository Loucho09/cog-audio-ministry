# Mobile pass tasks
Spec: [[mobile-pass]]

Order agreed by owner 2026-11-28:
1. Commit slice 1 (includes iPad hero fixes and tablet 3D, see [[3d-on-tablets-and-phones]]).
2. Light/dark eye-comfort feature (see [[dark-mode]]): skipped by owner 2026-11-29 for now; absorbed by [[hero-master-fix]] (slices 4-5).
3. Then mobile slices 2–4.

v1 (hero + nav):
- [x] 1. Mobile hero layout: stacked, wordmark, hidden quote/paragraph (quote into About on mobile), stacked buttons, short tooltip. + md tablet extras (quote visible, side-by-side buttons). Committed b41d8e1 (2026-11-28).
- [x] 2. Join us on touch: tap sequence, sonar every 5s, no hover-only effects. Done 2026-11-29 (commit ebe9e4b).
  - Hover colour gated to `(hover:hover)` and `(pointer:fine)`.
  - Touch press scale on pointerdown (pointerType filter, so touch laptops too). Springs back on pointercancel/leave.
  - Sonar 5s on touch, 4s on desktop.
  - Tap highlight off + `touch-action: manipulation`.
  - bfcache restore kills tweens.
  - Verified on emulated iPhone 13: tap -> "Let's go" -> /join, no sticky hover.
  - Known leftover, not fixed (see [[Backlog]]): on a mouse-primary laptop with a touchscreen, a finger tap still fires mouseenter hover scramble/scale.
- [ ] 3. (Absorbed 2026-11-29 by [[hero-master-fix]] slices 2-3; do there.) Mobile 3D + chapters: lighter scene, portrait shots, 250vh pin, chapter text top third, poster fallback with text, iOS pin safety.
- [ ] 4. Mobile navigation: full-screen menu, member login inside, hide-on-scroll header. + md: Member login in header.

v2 (sections + checks):
- [ ] 5. Section rhythm and grids (px-5, py-16, 1 column, cards, type sizes, tap targets, overflow).
- [ ] 6. Gallery scroll-snap swipe; schedule compact Sunday grid with next service on top.
- [ ] 7. Lighter mobile entrances; Lighthouse mobile; screenshots at 375/390/414/430/768.
