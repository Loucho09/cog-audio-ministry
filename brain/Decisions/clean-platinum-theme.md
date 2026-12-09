# Clean platinum theme (homepage `/` and `/login`)
Date: 2026-12-09. Owner approved. Status: built on `feature/clean-platinum-theme`, uncommitted, awaiting owner review.
**Status / PR (2026-12-09):** committed and pushed to origin on `feature/clean-platinum-theme` (82a61fd theme, 2ef047d trusted-hosts and HSTS test fixes, 22342e1 brain notes). PR #2 open against `main`, NOT merged (owner merges): https://github.com/Loucho09/cog-audio-ministry/pull/2 "Clean Platinum theme for homepage and login, plus security test fixes". Merge blockers: (1) full suite green, 8 password-change tests fail because of the uncommitted recovery-email work ([[Backlog]] clean platinum item h); (2) real-phone 360px check of `/` and `/login`, light and dark; (3) on-screen keyboard focus check of the homepage Join button and links. The "uncommitted" line above is superseded.
Related: [[homepage-immersive-3d]], [[login-immersive-exception]], [[homepage-immersive]], [[login-immersive]], [[homepage-console-brand]]
Supersedes: the cream/gold palette part of [[homepage-immersive-3d]] and [[login-immersive-exception]].

**Update (2026-12-09, 151b6dd):** the Platinum layout now also covers `/forgot-password` and `/reset-password`, and the full suite is green (2,375 passed, 2 skipped). Merge blockers left: real-phone 360px check and on-screen keyboard focus check. See [[password-pages-immersive]].

**Update (2026-12-09, bff309a):** PR #2 merged into main and deployed to production. The open points below are only the owner's phone and keyboard checks.

**Update (2026-12-09, d9b135e):** clean rerun of the full suite on `feature/clean-platinum-theme` gives 2373 passed, 2 skipped, 0 failed (619s); Pint passes. Merge blocker (1) (full suite green) is cleared. Branch local and origin both at d9b135e. PR #2 still open and not merged. Blockers left: 360px phone check and on-screen keyboard focus check. Brave theme hotfix is already on main ([[brave-theme-crash-fix]]).

## Decision
The immersive pages `/` and `/login` switch from cream/gold to "Clean Minimalist Light" with the H Platinum background.
The owner picked H from these preview options: Original, A Soft slate, B Mist, C Cloud grey, D Porcelain, E Pearl, F Ice, G Stone, H Platinum, I Silver.
Previews: `docs/design/clean-light/home.html`, `docs/design/clean-light/login.html`, `docs/design/clean-light/bg-switch.js`.

## Scope
- Colours only. No layout, copy or motion change.
- Applies to `/` and `/login` ONLY. Other pages keep the console theme.

## Palette (light)
- Background `#E4E8ED`. Panels `#F3F5F8` (frosted at the same alphas as before). Fields `#FFFFFF`.
- Text `#0F172A`. Body `#334155`.
- Muted: spec `#64748B`, implemented as `#5b6474` for AA (`#64748B` is 3.87:1 on `#E4E8ED`).
- Accent `#0284C7`: large text, borders, focus rings, 3D scene only.
- Accent text `#0369A1`: small text and links (`#0284C7` fails AA for small text).
- Second blue `#0EA5E9`.
- Primary button ink `#0F172A` on fill, white text on the dark fill.
- Light Join button hover fill `#0EA5E9` instead of `#0284C7` (ink on `#0284C7` is 4.36:1).

## Palette (dark)
- Background `#0B1120`. Text `#E2E8F0`.
- Accent `#38BDF8`. Second blue `#7DD3FC`.
- Panels `rgba(11,17,32,…)`.
- Primary button ink `#E2E8F0` on `#0B1120`.

## Status colours
- LIVE red kept: `#B91C1C` light, `#FECACA` dark.
- No green, no gold, no amber.

## Code notes
- Internal CSS rename: `--im-gold` becomes `--im-accent`; `.imm-gold` becomes `.imm-accent` (in `resources/css/immersive.css`).
- Tailwind theme tokens and console pages are unchanged.

## Open
- Owner review of the look in light and dark on `/` and `/login`.
- 360px real-device check pending (see [[Backlog]]).
