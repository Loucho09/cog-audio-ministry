# Controllable console hero
Status: done (2026-11-29), merged to local main via `homepage-hero-redesign` (not pushed)
Phase: 1 (homepage follow-up, branch `homepage-hero-redesign`)
Goal: The hero's CSS console becomes a playable mixing desk (owner brief "Controllable Console Hero (Full Build + Light/Dark Polish)"). Replaces [[hero-css-console]] and [[hero-console-story]].
Users: visitor

## Layout
- 16 channels on 2 layers (1-8 / 9-16), layer pill + swipe (>40px), MAIN strip.
- Desktop >=1024px: all 16 strips, layer pill hidden. Tablet: 8 + MAIN.
- Phones: fit-to-height with ResizeObserver, slotH formula from the brief. Slot is shortened so caps never sit under the challenge pill/CTAs, so on 360x640 the slot is 64-83px (below the brief's 96 minimum).
- Compact mode when viewport is under 720px tall.

## Controls
- Faders: pointer capture, tilt-corrected drag, dB tooltip, keyboard.
- Gain and pan knobs. MUTE/SOLO (solo logic; STREAM ignores solo). MAIN fader + mute.
- Scenes WORSHIP, MESSAGE, PRAYER, ALTAR CALL: 800ms easing, "edited" dot.
- EQ card: LOW/MID/HIGH +-15 dB, SVG curve, LEARN THIS ROLE opens #join with `join:open` role event (`sound`; `livestream` for STREAM).
- CLIP dots, feedback warning (PASTOR > .9), challenge "Make the pastor clear" + toast once, aria-live status line, haptics.

## Sound
- Web Audio "Amazing Grace" (G, 3/4, 72 BPM), synthesized, no audio files.
- Starts only on HEAR IT tap. Suspends when tab hidden or hero off-screen.
- Per-channel EQ chain, panner, analysers, reverb send/return, compressor.

## Meters
- Real RMS when sound is on; gentle fake idle animation when off.
- React to mute, solo, fader and MAIN mute.

## Theme
- Light/dark tokens in `resources/css/console.css`, switched by the site's `dark` class.

## Files
- New: `resources/js/console/{config,model,audio,ui,meters,index}.js`, `resources/css/console.css` (imported from `app.css`), `resources/views/components/hero/console.blade.php`.
- Reworked: `hero.blade.php`.
- Removed: `resources/js/home/hero-console.js`, `components/home/partials/hero-console.blade.php`, the 4 desktop scroll chapter panels (SCENE 01-04), the old "SCENE 03 - SUNDAY SERVICE - ON AIR" screen (next-service label lives in the LIVE badge only).
- Debug hook `window.__console` only with `?consoleDebug`.

## Verified
- Full suite 1068 (1067 pass, 1 skip), build, pint.
- Screenshots 360-1440, both themes.
- Headless audio checks all pass: mute, fader 0, solo, gain, EQ, PLAYBK, MAIN mute, MESSAGE scene, next verse queued.
- Review fixes applied: start/stop race, slider focus + Home/End/Page keys + aria-orientation, feedback/challenge announced to aria-live, meter node cache, swipe reset, card focus, desktop verse/console overlap.

## Known open
- MUTE/SOLO keys 14-17px tall (under the 32px target; stacked keys cannot each reach 32px). See [[Backlog]].
- Unused `--color-hw-*` tokens remain in `app.css` (backlog).

## 2026-11-30 gap-fix pass (commit 1768963)
Owner brief "Controllable Console Hero (Full Build + Light/Dark Polish)". Status stays done.
- Verified against brief: theme tokens, EQ graph, formulas already matched. The brief's console-reference.html was not provided; built from brief text.
- Sound: AG saw pluck. CHOIR R same register and level, detuned x1.004, +30ms, formants 360/940. EG sine swell with triangle fifth. HOST/PASTOR speech: first syllable group always sounds.
- Hold instead of off: hidden tab or hero off-screen now HOLDS (suspends AudioContext, ON label stays, resumes when back). A tap while held stays held. Previously it switched sound OFF. Behaviour change, owner sign-off pending (see [[Backlog]]).
- fit(): brief formula clamp(64, (stageH-24)/0.9-236, 250) plus 6px shrink. MAIN-inside-stage rule only below 1024px (on desktop it shrank every fader to 96px).
- Challenge check skipped while a scene recall eases (model.easing). MESSAGE to PRAYER easing passed through a "clear" mix and completed the challenge by itself.
- Challenge pill moved off the console into the hero CTA row beside the Volunteers chip (one nowrap row). Visible chip text is "Volunteers needed" at every size; roles "sound, stream, stage" kept as sr-only. Phone chip 10px, 0.04em tracking. Compact phones (<720px tall) still hide the chip by earlier design, so the pill sits alone there.
- TILT = 1/(scale*0.9) from measured plane scale.
- data-role hooks on all controls. `?consoleDebug` exposes read-only `window.__console` (context, nodes() analysers, state()).
- Verified: Pest 1067 pass / 1 skip; npm run build ok; pint ok. Playwright real-time audio check 106/106 (drives the real UI, reads AnalyserNodes, measures windows in AudioContext time). Screenshots 6 sizes x 2 themes, phone fit checks at 360x640, 375x667, 390x844, 412x915, 430x932: 138/138 (gaps <=16px, JOIN US visible, every cap incl MAIN hittable at 0 and full, no NaN, no console errors).
- Open items: see [[Backlog]] (2026-11-30 console entries).

Permissions: public, no auth.
Out of scope: audio files, 3D desk (stays off).
Tasks: none (single build).
Notes / decisions: [[console-hero-color-exception]], [[hero-css-console]], [[hero-console-story]], [[homepage-full-improvement]]
