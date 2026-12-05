Obsolete 2026-11-29: replaced by [[hero-controllable-console]]

# Hero CSS console
Status: obsolete 2026-11-29, replaced by [[hero-controllable-console]] (was built and merged to local main via `homepage-hero-redesign`)
Phase: 1 (homepage redesign, branch `feature/homepage-redesign`)
Goal: Owner design 2026-11-29 (`cog_hero_all_breakpoints_readable_channels.html`): a tilted CSS mixing console (readable channels) as the hero visual on phones and tablets, plus a new hero text block on every size. The three.js desk stays on capable desktops.
Users: visitor

## Owner decisions (2026-11-29)
- 3D desk: keep on capable desktops (>=1024, fine pointer). CSS console below 1024 replaces the poster, chapter frames and canvas.
- Fonts: add Allison (Bunny) for the hero word "Audio" and Montserrat 800 for "COG", hero wordmark only. Everything else stays Schibsted Grotesk / JetBrains Mono. Needs decision note (amends "no script font").
- Colors mapped to brand: ON AIR and the next-service dot in `signal`; meters blue with a red peak segment only; muted button red (hero exception). No green, no amber.

## Screens / routes
`/` hero only.
- Phone (<768): header, text block top, console bottom ~48% height (8 channels), CTAs stacked at bottom.
- Tablet portrait (768-1023): same, 12 channels, CTAs in a row.
- Tablet landscape / desktop (>=1024): text left over a left-to-right scrim; 3D desk as today. Fallback when 3D cannot run: see open question 2.

## Console contents
Per channel: number, scribble-strip name, 2 knobs, MUTE/SOLO, dB scale (+10 to ∞), meter, fader. PASTOR selected (blue strip), PLAYBK muted. Scene screen: "SCENE 03 · <next service> · ● ON AIR · MAIN L/R -6 dB". Channel names are decorative (from the design). The console is `aria-hidden`.
Motion: meters and faders animate (JS, ~12 fps updates), slow camera drift (CSS). Paused off-screen. Reduced motion: static.

## Text block (all sizes)
`CH 00 — Church of God · Dasmariñas` label, "COG" + "Audio" (Allison, rotated) + "MINISTRY", tagline, Psalm 66:8 verse (from config), "● NEXT SERVICE · <day time>" from the services table, volunteers pill above CTAs, JOIN US (existing join-cta) + SEE SERVICE TIMES. h1 keeps the full name as text.

## Data changes
None. Hero receives the next service from the existing `ServiceSchedule` data.

## Permissions
Public.

## Out of scope
Changes to the 3D desk itself, other homepage sections, new packages (Allison is a web font, not a package).

## Owner answers (2026-11-29, second round)
1. Chapters: no pin below 1024 (one screen, like the design). Desktop 3D keeps its chapters.
2. Desktop fallback when 3D cannot run: the CSS console in the wide layout (static under reduced motion), not the poster.
3. Wordmark: text on every size. "COG" in Montserrat 800 (matches the official logo), "Audio" in Allison, "MINISTRY" in Schibsted. The logo image stays in the navbar. Montserrat 800 and Allison are used only in the hero wordmark; the rest of the site stays Schibsted Grotesk.

## Outcome (2026-11-29)
- CSS console is the hero visual on all sizes. The 3D desk is off (`const DESK_3D = false` in `resources/js/home/hero.js`) because the three.js camera could not match the CSS framing. The 3D code is kept. This replaces owner decision 1 above.
- Desktop (>=1024, motion on) runs a 400vh scene story driving the CSS console: SCENE 01 Power on, 02 The fader, 03 The mix, 04 The room. Labels changed from CH to SCENE; CH numbering is kept for page sections. Lines never overlap. The wordmark returns to opacity 1.
- No pin below 1024. No visible loader.
- The "We serve our church through sound…" paragraph moved from the hero to About.
- Next service is computed by `ServiceSchedule::nextOccurrence()` (Manila time, 90-min "Live now" window, malformed slots skipped).
- Header is opaque, no shadow. Marquee has soft fades. About stats count to real figures (4 churches, 11 services/week).
- Fonts: Montserrat 800 "COG" and Allison "Audio", hero only. See [[hero-wordmark-fonts]].
- Known: in light mode the dark console fades through a soft grey (inherent). See [[Backlog]].
- Checks 2026-11-29: tests 1029 (1028 pass, 1 skipped), Pint ok, build ok. Lighthouse A11y/BP/SEO 100 on mobile and desktop.
- Perf (medians of 3, same conditions, base 02c9c39 vs 8c3c50e): mobile 70 → 79, desktop 99 → 99. Mobile is still under 90. Top cost: Style & Layout ~1.7s (console animation/GSAP suspected). See [[Backlog]].
- Desktop now matches the owner's design screenshot: the console spans the full hero width from 26% down, behind the text, with the design's left-to-right scrim (`.hero-sscr`). The fader track is 460px and the console starts lit.
- Marquee redesigned: theme tokens `marquee-*`, 1px hairlines, no fades, 8px accent dots instead of CH labels, two rows on a 24s CSS loop. Pauses on hover and off-screen; static under reduced motion. The GSAP velocity effect was removed.
- Perf: mobile 73 → 85, desktop 97 (median of 5, live PHP server). A11y, Best Practices and SEO 100. Owner chose to push at 85; 90+ moves to Phase 7.
- Left on mobile: TBT ~500ms (first layout of ~1,400 objects, Alpine.start, home setup).
- Options for later: content-visibility below the fold (+4, risky); drop Alpine on the homepage; render only the visible channels on phones; a real nginx/php-fpm host (+2). See [[Backlog]].
- Other: About h2 is no longer hidden from screen readers (a11y fix); `x-ignore` on the console and marquee; meters use direct transforms.
- Fonts self-hosted (no Bunny). See [[self-hosted-fonts]].
- Checks: tests 1029 (1028 pass, 1 skipped), Pint ok, build ok, smoke test of 47 requests ok.
- Status: done 2026-11-29 (pushed, commit c1d09b2).

Tasks: [[hero-css-console-tasks]]
Notes / decisions: [[hero-join-brand-exception]], [[homepage-console-brand]], [[hero-master-fix]], [[mobile-pass]]
- 2026-11-29: owner removed the hero readout rail (01 Front of house ... Sunday services); the console now runs to the bottom of the hero.
