# Self-hosted fonts

Date: 2026-11-29
Status: accepted

## Decision
Fonts are self-hosted, not loaded from Bunny.
- Fonts: Schibsted Grotesk, JetBrains Mono, Montserrat 800, Allison.
- Latin woff2 only, 9 files in `public/fonts/ministry/`.
- `@font-face` rules in `resources/css/app.css`.
- 5 `<link rel="preload">` tags in the public layout.
- Bunny font links removed from all 3 layouts.

## Why
- Lighthouse trace showed 3 full-page relayouts as Bunny fonts arrived about 1.1s in.
- Self-hosting was the biggest performance win.

## Notes
- No package added.
- All four fonts are licensed under the SIL Open Font License (OFL).
- Commit `c1d09b2` on `feature/homepage-redesign`.
- Related: [[homepage-console-brand]], [[hero-wordmark-fonts]], [[hero-css-console]].
