# Brave theme toggle crash fix
Date: 2026-12-09. Status: done. Commit 1fb309c on main (owner pushed; owner confirmed fixed in Brave).
Related: [[dark-mode]], [[homepage-immersive-3d]], [[login-immersive-exception]]

## Problem (bug)
- Rapid light/dark clicks in Brave crashed the homepage tab ("Aw, Snap! STATUS_BREAKPOINT").
- Cause (likely): repeated View Transition snapshots over the WebGL canvas.
- Only the owner's Brave showed it. Could not reproduce in Chrome or a fresh Brave profile.

## Fix
- `resources/js/immersive/index.js`: when `'brave' in navigator`, the theme switch uses the plain crossfade instead of a View Transition.
- Same approach as the existing Electron workaround.

## Trade-off
- Brave users get a plain crossfade, not the View Transition. Other browsers are unchanged.

## Shipping
- Branch `hotfix/brave-theme-crash`, commit `1fb309c` "fix(home): plain crossfade theme switch in Brave to stop render crash".
- Change: `initThemeSwitch` in `resources/js/immersive/index.js` adds `|| 'brave' in navigator` to the crossfade fallback condition.
- Fast-forward merged into `main` by the owner and pushed. `origin/main` = `1fb309c`.
- No PHP tests cover it (JS-only). Checked by the owner in Brave.
- Note (resolved 2026-12-09, PR #2 merged as `bff309a`): `main` did not yet have test fix `2ef047d` (trusted-hosts / HSTS test isolation). That lives on `feature/clean-platinum-theme` ([[clean-platinum-theme]]).
