# Mobile pass judgment calls

Status: decided 2026-12-05 while building slices 4-7 on `feature/mobile-pass` (uncommitted). Owner to confirm on phone check.
Phase: 7 (mobile pass, see [[mobile-pass]] and [[mobile-pass-tasks]])

Calls:
- Mobile menu background uses the `background` token, not the `console` navy (#0F172A) named in the spec. Reason: readable in light and dark.
- Section rhythm: kept `py-24 lg:py-32` from [[card-style-and-section-rhythm]], not the `py-16` in the mobile spec. Only the container changed to `px-5 sm:px-6 lg:px-8`.
- Tapping the menu backdrop no longer closes the menu. The X button and Escape close it.
- Header hides on scroll down below xl. Never in the admin preview, never while keyboard focus is inside the header.
- Gallery desktop pin only on `(min-width: 1024px) and (pointer: fine)`. iPad landscape swipes natively.
- Entrances: light fade-up on touch devices and below 1024px, via `gsap.matchMedia`.
- Member Login: in the header from md; at the bottom of the full-screen menu on phones.
