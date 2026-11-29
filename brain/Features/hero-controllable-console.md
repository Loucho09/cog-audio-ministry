# Controllable console hero
Status: done (2026-11-29, pending the push)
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

Permissions: public, no auth.
Out of scope: audio files, 3D desk (stays off).
Tasks: none (single build).
Notes / decisions: [[console-hero-color-exception]], [[hero-css-console]], [[hero-console-story]], [[homepage-full-improvement]]
