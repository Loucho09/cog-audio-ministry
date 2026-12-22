# Login immersive brand exception (`/login` only)
Date: 2026-12-09. Owner approved. Status: built on `feature/login-immersive`, uncommitted, awaiting owner review.
Palette superseded 2026-12-09 by [[clean-platinum-theme]] (the cream/gold palette below is no longer used; the rest of this note still applies).
Related: [[homepage-immersive-3d]], [[homepage-immersive]], [[login-immersive]], [[login-and-dashboard-decisions]], [[homepage-console-brand]]

## Decision
The `/login` page follows the same immersive look as the homepage: cream/gold light mode, `#04060C` dark, gold accent, frosted panel (16px radius), pill inputs and buttons.
This exception covers `/login` ONLY.

## What the exception allows (login only)
- Palette: the `--im-*` tokens in `resources/css/immersive.css`, scoped to `.imm-login*`.
- A lazy 2D gold-dust canvas and a soft cross of light. It is NOT the three.js scene.
  Code: `resources/js/immersive/login-dust.js` (about 2.35 kB chunk, loaded after first paint or idle).
- Dust rules: reduced motion shows one still frame; the canvas pauses when the tab is hidden; the form works without JS.
- Pill buttons and inputs, 16px panel radius.

## What stays the same
- Forgot password, reset, confirm, verify, change-password and set-password pages keep the console rules and their old look. (superseded 2026-12-22 by [[public-site-immersive-look]])
- The login behaviour is unchanged (status messages, throttle countdown, aria, show/hide password, caps lock, remember me, submit guard).
- Text and errors keep the accessibility rules. The error red is the LIVE red token.
- No invented content. The verse comes from `config/ministry.php` (`ministry.scripture.login`, Psalm 33:3).

## Deviations from the mockup (`docs/design/login-immersive/login.html`)
- Input borders darker (3:1 contrast). Focus outline 2px gold.
- Panel slides in only (no fade), to protect LCP.
- Phone wordmark smaller. Verse hidden at 600px and below.
- "Forgot your password?" text kept.
- Caps-lock warning is text only.

## Update 2026-12-09 (owner choice)
- Forgot password and reset password now use the same immersive light layout. See [[password-pages-immersive]].
- The light palette moved to Platinum (`#E4E8ED` page, `#F3F5F8` panels). See [[clean-platinum-theme]]. This replaces the cream/gold light palette above on these pages and on `/` (owner approved 2026-12-09, PR #2).
- Confirm, verify and change-password pages still keep the console rules.

## Relation to older notes
- [[homepage-immersive-3d]] said login keeps the console rules. That is superseded for `/login` only by this note.
