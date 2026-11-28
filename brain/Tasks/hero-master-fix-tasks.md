# Hero master fix tasks
Spec: [[hero-master-fix]]
Decision: [[dark-palette-navy]]

Owner chose run all slices, report at the end (2026-11-29).

- [ ] 1. A bugs 1-5 and 7: transparent wordmark, text visible by default + intro, loader overlay and same framing (CLS 0), Join scramble/touch rules, border light + underline, marquee-to-About fade.
- [ ] 2. A6: 5 chapters on all sizes (400/300/200vh pin), pre-rendered chapter frames crossfade, refresh on resize/rotate, `ignoreMobileResize`.
- [ ] 3. B layout: 100svh hero per breakpoint (phone, tablet, 1024-1279, >=1280), chevron clearance, no overflow.
- [ ] 4. C tokens and theme site-wide: CSS vars, class dark mode, no-flash head script, 400ms transition, all sections/footer/menu/focus rings, AA, photo dimming.
- [ ] 5. C hero light/dark palettes + 3D light tween on theme change.
- [ ] 6. D verification and review: screenshots, Lighthouse, build, tests, pint, `reviewer`, brain update.
