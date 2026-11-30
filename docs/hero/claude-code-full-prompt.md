# COG Audio Ministry: Controllable Console Hero (Full Build + Light/Dark Polish)

You are working in the existing Laravel project (Blade + Tailwind + Alpine, with GSAP/Lenis already set up) on branch `homepage-hero-redesign`.

The attached `console-reference.html` is the approved working prototype. Match its look and behavior.

Do **not** redesign anything. Only make the console controllable, add the sound, and apply the light/dark polish below.

---

## 0. Ground rules

- **Keep the current hero design exactly as approved:**
  - The wordmark: "COG" in Montserrat 800, "Audio" in Allison script rotated about −7°, then "MINISTRY" in spaced mono.
  - The tagline "Serving together with heart and harmony."
  - The Psalm 66:8 verse.
  - The LIVE / next-service badge.
  - JOIN US (primary, with the animated meter bars, border light and sonar) and SEE SERVICE TIMES (outline).
  - The cinematic low-angle dLive-style console behind and below the content.
- **No hard edges or "limit lines" anywhere.** Every section boundary fades. Never use a visible border or a hard crop on the console.
- **Before writing code:** read the existing hero Blade partial, the Tailwind config, the theme toggle logic and the JS entry, then reuse what's there.
- **Ask before:**
  - installing a new dependency;
  - changing anything outside the hero;
  - deleting files.

---

## 1. File structure (suggested; adapt to what exists)

```
resources/views/components/hero/console.blade.php   ← markup (strips are rendered by JS from config)
resources/js/console/config.js      ← channels, scenes, pans, song data
resources/js/console/ui.js          ← render, drag, knobs, keys, layers, scenes, EQ card
resources/js/console/audio.js       ← Web Audio graph + Amazing Grace scheduler
resources/js/console/meters.js      ← meter loop, clip, feedback warning, challenge
resources/css/console.css           ← theme tokens + console styles
```

- Load the console module with a dynamic `import()` after first paint, so the hero text is never blocked.
- Keep the console code isolated. It must not break any other page.

---

## 2. Console layout

- **Strips on screen:** 8 channel strips plus a MAIN master strip.
- **Layers:** two layers, 1–8 and 9–16, switched by a pill `[1–8 | 9–16]` at the top-left of the console. A horizontal swipe of more than 40px on the console surface also switches layers. On a switch, the bank slides out by 40px, fades, re-renders, then slides in.
- **3D look:** CSS 3D. The container has `perspective: 1100px; perspective-origin: 50% -20%`, and the console plane has `rotateX(24deg)` with `transform-origin: top`.
- **Top fade:** the top of the console fades in with a mask: `transparent 0 → rgba(0,0,0,.4) 9% → #000 18%`. There must be no gray band.
- **Other overlays:**
  - a vignette;
  - a radial spotlight layer (see the theme tokens);
  - a blurred ambient glow blob on the right edge;
  - a 40px bottom fade into the page background.
- **Each channel strip, top to bottom:**
  1. The channel number, plus a CLIP dot.
  2. The LCD scribble strip (the name). Tapping it selects the channel and opens the EQ card. The selected LCD glows blue.
  3. A GAIN knob.
  4. A PAN knob.
  5. MUTE and SOLO keys.
  6. A 24-segment LED meter beside the fader slot, with the fader cap in the slot.
- **The MAIN strip has:**
  - the label MST;
  - the LCD "MAIN";
  - a tall MUTE key;
  - L and R meters;
  - a red master fader cap.
- **Overlays on top of the console:**
  - The layer pill (top-left).
  - The scene name readout "SCENE 01 · WORSHIP" in mono accent color, centered at about 46%.
  - The speaker pill (top-right).
  - The scene buttons row.
  - The feedback warning.
  - The success toast.
  - The EQ card.

---

## 3. Channels (16)

| # | LCD | Title | Description |
|---|-----|-------|-------------|
| 1 | KICK | Kick drum | Soft heartbeat under the hymn |
| 2 | SNARE | Brushes | Gentle brushes that keep time |
| 3 | BASS | Bass | Low notes that hold the song together |
| 4 | AG | Acoustic guitar | Fingerpicked chords |
| 5 | KEYS | Piano | The chords the church follows |
| 6 | PASTOR | Pulpit mic | The message. Handled by the FOH engineer |
| 7 | WL 1 | Worship leader | The melody the church sings |
| 8 | WL 2 | Harmony vocal | The second voice that blends |
| 9 | CHOIR L | Choir left | Choir voices, left side |
| 10 | CHOIR R | Choir right | Choir voices, right side |
| 11 | EG | Electric guitar | Soft swells for atmosphere |
| 12 | PAD | Ambient pad | The wash under prayer |
| 13 | PLAYBK | Playback | Walk-in music box track |
| 14 | HOST | Host mic | Announcements and welcome |
| 15 | STREAM | Stream send | Sends the mix to the livestream. Not heard in the room |
| 16 | FX | Reverb return | The space and depth on vocals |

- **Default pans:** `[.5,.5,.5,.35,.6,.5,.5,.55,.2,.8,.7,.5,.5,.5,.5,.5]`
- **Defaults for every channel:** gain .5, EQ flat (.5 / .5 / .5).

---

## 4. Controls (all must work)

- **Faders:**
  - Drag with pointer events and `setPointerCapture`.
  - Convert drag distance to fader travel with `TILT = 1/(scale*0.9)`, so the cap follows the finger despite the 3D tilt.
  - Clamp the value to 0–1, and guard against NaN.
  - While dragging, the cap gets a cyan glow ring, and a dB tooltip appears above it. The tooltip hides 900ms after release.
  - **dB mapping:** f ≥ .5 → `(f-.75)/.25*10`; f < .5 → `-10-(.5-f)/.5*50`; f ≤ .01 → `-∞`.
  - **Keyboard:** ArrowUp and ArrowDown move the fader ±0.02.
- **Knobs (gain, pan, EQ):**
  - Vertical drag: 90px is the full range for gain/pan, 80px for EQ.
  - Draw the value as a 270° arc with a conic-gradient plus a mask.
  - The pointer needle rotates from −135° to +135°.
  - Each knob has `role="slider"` and an aria-label.
- **MUTE:** the key turns red with a glow.
- **SOLO:** the key turns amber.
  - Solo logic: if any channel except STREAM is soloed, only soloed channels are audible.
  - STREAM ignores solo.
- **The MAIN fader and MAIN MUTE** control the master gain. MAIN MUTE silences everything.
- **Scenes:** WORSHIP, MESSAGE, PRAYER and ALTAR CALL.
  - Recalling a scene eases every fader over 800ms with easeInOutQuad, sets the mutes and clears solos.
  - **Clamp the easing progress `k` to the 0–1 range.** The rAF timestamp can come before t0, which once produced f = −4996 and a non-finite AudioParam error.
  - Any manual change after a recall marks the scene edited: a small amber dot on the scene button.

```js
WORSHIP:    f:[.55,.5,.6,.6,.62,.3,.74,.62,.55,.55,.45,.5,.4,.45,.62,.6]  m:[12,13]
MESSAGE:    f:[0,0,.3,.3,.4,.78,0,0,0,0,0,.4,0,.4,.62,.35]                m:[0,1,6,7,8,9,10,12,13]
PRAYER:     f:[0,0,.35,.4,.55,.66,.3,.2,.3,.3,.4,.62,0,.4,.62,.5]         m:[0,1,12,13]
ALTAR CALL: f:[.35,0,.5,.55,.6,.66,.66,.5,.45,.45,.4,.58,0,.4,.62,.6]     m:[1,12,13]
```
(Mute indexes are zero-based.)

- **EQ card:**
  - Opens on an LCD tap. It shows:
    - "CH 06 · PASTOR", then the title and description;
    - the EQ graph;
    - the LOW / MID / HIGH knobs;
    - "LEARN THIS ROLE →" linking to the volunteer/roles page.
  - It closes with ×.
  - The EQ range is ±15 dB.
- **Status line:** use an aria-live polite region to describe each action. Examples:
  - "PASTOR fader −2.4 dB"
  - "KEYS soloed: only soloed channels play"
  - "Scene recalled: MESSAGE"
  - "STREAM … (stream only, not heard in the room)"
- **Haptics:** call `navigator.vibrate(10)` on taps where supported, inside a try/catch.

---

## 5. Feedback warning, clip lights and challenge

- **CLIP dot:** lights for 1.5s when the level is above .92, or when fader > .9 and gain > .6 on an audible channel.
- **Feedback warning:** while PASTOR is above .9 and audible, show a flashing red pill "⚠ FEEDBACK! BRING PASTOR DOWN".
- **Challenge pill:** "CHALLENGE · Make the pastor clear". It sits **in the CTA area, on the same row as the "Volunteers needed" chip** (both `white-space: nowrap`), never on top of the console, so it can't cover any fader.
  - It completes when all of these hold:
    - PASTOR is audible, with .62 < f ≤ .9;
    - every audible band channel (KICK–PAD, except PASTOR) is below .5 or at least .25 below the pastor;
    - the current scene is not an un-edited MESSAGE recall.
  - On completion:
    - the pill turns blue and reads "CHALLENGE COMPLETE";
    - a toast shows "That's it, the message is clear. That's what we do every Sunday. JOIN US →" for 4.5s;
    - the challenge runs only once.

---

## 6. Sound: "Amazing Grace" (Web Audio, no audio files)

- **Starting and stopping:**
  - Sound starts only on the user's tap of the speaker pill. The pill reads "▶ HEAR IT" when off and "ON" (blue, soft pulse) when on, with `aria-pressed`.
  - The first tap creates the AudioContext. Later taps call `resume()` or `suspend()`.
  - Auto-suspend on `visibilitychange` when the page is hidden.
- **Graph:**
  - **Per channel (0–13):** input gain → lowshelf 250 Hz → peaking 1 kHz (Q .8) → highshelf 2.5 kHz → fader gain → StereoPanner → master.
  - **Analyser:** each fader gain also feeds an AnalyserNode with fftSize 256.
  - **Reverb send:** channels 3–10 and 13 (AG, KEYS, PASTOR, WL 1, WL 2, CHOIR L/R, EG, HOST) send to a convolver. The convolver uses a generated 2.6s stereo decaying-noise impulse, with a send gain of .5.
  - **Reverb return:** the convolver output → the FX return gain → master. FX also has its own analyser.
  - **Master:** master → DynamicsCompressor (threshold −18) → destination. The master also goes through a splitter to L and R analysers for the MAIN meters.
- **Channel gain:** `aud(i) ? pow(f,2.2)*(.25+gain*1.5) : 0`, applied with `setTargetAtTime(..., .03)`.
  - FX return = chG(15) × 2.2.
  - Pan = `(p-.5)*2`.
- **Master gain:** `mute ? 0 : pow(f,2)*1.4`.
- **Song:** key of G, 3/4 time at 72 BPM.
  - **Melody (MIDI note, beats):**
    `[62,1],[67,2],[71,.5],[67,.5],[71,2],[69,1],[67,2],[64,1],[62,2],[62,1],[67,2],[71,.5],[67,.5],[71,2],[69,1],[74,3],[74,2],[71,1],[74,2],[71,.5],[67,.5],[71,2],[69,1],[67,2],[64,1],[62,2],[62,1],[67,2],[71,.5],[67,.5],[71,2],[69,1],[67,3],[67,2]`
  - **Chords per bar:** `G G C G G D D D G G C G G D G G`
  - **Voicings:** G = 55/59/62, C = 48/52/55, D = 50/54/57.
  - **Bass roots:** G 43, C 36, D 38.
  - **WL 2 harmony:** a diatonic third below the melody (G major scale lookup).
- **Instruments:**
  - **KICK:** sine 110 → 40 Hz on beat 1.
  - **SNARE:** bandpassed noise brushes on beats 2 and 3.
  - **BASS:** sine plus triangle root, lowpassed.
  - **AG:** fingerpicked arpeggio in eighths: a triangle (lowpass 3.2 kHz, amp .10) plus a short sawtooth pluck (lowpass 7 kHz, amp .05). The saw layer gives real treble, so the HIGH EQ is audible.
  - **KEYS:** triangle chord plus a sine octave.
  - **PASTOR and HOST:** random formant-syllable "speech". HOST speaks every 4th bar.
  - **WL 1 and WL 2:** formant "vox" voices (a sawtooth through three bandpass formants, 5.2 Hz vibrato).
  - **CHOIR L/R:** soft vox pads every 2 bars, **same register and level on both sides** (amp .12). CHOIR R is detuned ×1.004, starts 30ms later and uses a different vowel (formants 360/940 Hz), so L and R are balanced but not identical.
  - **EG:** a sine swell (amp .10) plus a triangle fifth (amp .05), so it can be heard in the mix.
  - **PAD:** a lowpassed saw plus sine.
  - **PLAYBK:** a music-box sine pattern.
- **Scheduler:**
  - `schedule(t0)` queues one full verse (16 bars = 48 beats) and returns the end time.
  - A `setInterval(pump, 500)` queues the next verse 4s before the current one ends, **only while sound is on**.
- **STREAM:** has no audio node. Its meter = MAIN level × pow(f, 1.5) × 1.4.

---

## 7. Meters

- Update every 70ms with rAF.
- **Sound on:** level = `(20*log10(rms)+54)/54`, clamped to 0–1.05, smoothed 50/50 with the previous reading.
- **Sound off:** a gentle fake animation, chG × a per-channel base × **3.4** × a sine wobble, so the console looks alive.
- **Meters must react to the controls:** mute, solo, fader at 0 and MAIN mute all drop them to 0.
- **Segment colors:** 24 segments; the top 3 are red, the rest are #0EA5E9.
- **Unlit segments use the neutral `--led-off` token. Never a tinted color.**
- Lit segments use `currentColor` with a 5px glow.
- JOIN US meter bars animate in the same loop.

---

## 8. Theme tokens (light/dark polish; this is the main fix)

Use CSS variables on the hero root and switch with the site's existing theme toggle. The initial theme follows `prefers-color-scheme` unless the user has chosen one.

**Transitions:**
- Background, border, color and shadow transition over .45s.
- Exception: meter LEDs, fader caps and knob needles have `transition: none`.

| Token | Dark | Light |
|---|---|---|
| page bg | #0B1120 | #EEF2F7 |
| text / text-2 / muted | #E2E8F0 / #CBD5E1 / #94A3B8 | #0F172A / #334155 / #64748B |
| console plate | #1c2431 → #0c1119 | #f3f5f8 → #d4dbe3 |
| brushed lines | rgba(255,255,255,.03) | rgba(255,255,255,.45) |
| LCD bg / text | #0c3550 → #072235 / #cdeeff, glow | #fff → #eaf0f6 / #0F172A, no glow |
| knob body | #3d4757 → #11151c | #fff → #c5ced9 |
| knob ring | **#1a2433** | #dfe5ec |
| key bg / text | #2b3444 → #191f2a / #9fb0c6 | #fff → #e2e8ef / **#334155** |
| fader slot | #010203 | #5b6675 |
| meter bg | #020305 | #b9c3cf |
| **--led-off** | **#141a24** | **#c3ccd7** |
| **ambient red glow** | **rgba(127,29,29,.38)** | **rgba(200,120,110,.08)** |
| **spotlight** | **rgba(56,189,248,.07)** | **rgba(255,255,255,.25)** |
| vignette | rgba(0,0,0,.4) | rgba(148,163,184,.22) |
| card / border | #111827 / #243047 | #fff / #DDE3EA |
| accent | #7dd3fc | #0284C7 |
| **EQ graph bg** | **#0b1220** | **#f8fafc** |
| EQ grid / 0 dB line | rgba(148,163,184,.12 / .35) | rgba(100,116,139,.14 / .40) |
| LIVE badge text / bg | #fecaca / rgba(239,68,68,.14) | #B91C1C / rgba(239,68,68,.08) |

**EQ graph (replaces the old filled block):**
- SVG viewBox 120×50.
- Grid lines at x = 30/60/90 and y = 12.5/37.5, plus a dashed 0 dB line at y = 25.
- Labels "100 / 1k / 10k" in 5.5px mono, muted color.
- **Curve:** sampled every 2px.
  - `lo = 1/(1+e^((u-.28)*18))`
  - `hi = 1/(1+e^(-(u-.72)*18))`
  - `mid = e^(-((u-.5)/.14)^2)`
  - `y = 25 - (eL*lo + eM*mid + eH*hi)*18`, where e = (value − .5) × 2.
- Stroke #0EA5E9 at 1.8px; area fill from the 0 dB line at rgba(14,165,233,.16).

**Both modes must be easy on the eyes:**
- No pure #000 or #fff page backgrounds.
- There must be no colored stripes from unlit LEDs and no harsh red edge.
- The light-mode console must look like brushed silver, not a gray block.

---

## 9. Responsive

- **Phone (≤ 480px):** the layout in the reference.
  - Header, then the content block, then the console filling the remaining height (min 200px), then the volunteers chip and full-width JOIN US / SEE SERVICE TIMES.
  - No large empty gaps.
- **Tablet portrait (768–1024):**
  - Content top-left.
  - The console wider, showing all 8 strips plus MAIN.
  - Keep both layers.
- **Tablet landscape and desktop (≥ 1024):**
  - Content on the left, about 40%.
  - The console full-bleed behind and right of the content, fading into the page on every edge.
  - Desktop may show 16 strips at once. If so, hide the layer pill.
### 9a. Mobile spacing fix (too much empty space on phones)

Use the layout of the attached `console-reference.html`: the hero fills exactly one screen with no dead gaps.

- **Hero height:** `height: 100svh` (fall back to `100vh`) on phones. The hero is a flex column: header → content → console stage (`flex: 1`) → CTA block.
  - Do not center the content vertically.
  - Do not use `justify-content: space-between`.
  - Do not add margin spacers.
- **Spacing values:**
  - header 50px;
  - content padding-top 4px;
  - 4–6px gaps between the wordmark, MINISTRY, the tagline, the verse and the LIVE badge;
  - LIVE badge → console 0px (the console overlays start right under it);
  - CTA block padding `0 20px 16px`, with 8px between the buttons.
- **The console fills the leftover height (fit-to-height):**
  - Measure the stage height with a ResizeObserver.
  - Start from `slotH = clamp(64, (stageH - 24) / 0.9 - 236, 250)` px, then **measure and shrink in 6px steps** until both of these hold:
    - the bottom of the fader slots (`getBoundingClientRect`) sits above the stage bottom minus the 40px bottom fade;
    - the MAIN slot's right edge plus 12px sits inside the stage (the perspective widens the bottom of the console).
  - The reason: with the old formula, a fader pulled all the way to 0 ended up **under the CTA buttons or off the right edge**, so it could not be grabbed again.
  - The console plane uses `left: 18px; right: 18px`, and the MAIN section gets `padding-right: 16px`.
  - Set `--slotH` on the meters and fader slots, and `--planeH = 86 + 150 + slotH + 30` on the console plane.
  - Set the fader travel `RANGE = slotH - 32`, then re-place every fader cap and the master.
  - Result: tall phones get longer faders, not empty space. Short phones still show every control.
- **Compact mode for phones shorter than 720px:**
  - hide the "CH 00 — CHURCH OF GOD" eyebrow;
  - hide the "Volunteers needed" chip;
  - put JOIN US and SERVICE TIMES side by side, each `flex: 1` and 44px tall. "SEE" is dropped from the label;
  - the wordmark scales to .82 (height 56px);
  - the challenge pill stays in the CTA row;
  - **keep the Bible verse and the LIVE badge.**
- **Check at 360×640, 375×667, 390×844, 412×915 and 430×932, in light and dark:**
  - no vertical gap larger than 16px between hero elements;
  - no page scroll is needed to reach JOIN US;
  - **every fader cap, including MAIN, can be grabbed at 0 and at full** (use `elementFromPoint` at the cap center);
  - nothing overlaps.

- Touch targets are at least 32px, scaled with the console where needed.
- The console plane uses `touch-action: pan-y`, so vertical page scroll still works outside the caps and knobs.

---

## 10. Accessibility and performance

- **Accessibility:**
  - Every control is keyboard reachable and has aria labels and `aria-valuetext` (dB).
  - The status line is aria-live.
  - `prefers-reduced-motion`: no scene easing, no pulse or sonar, static idle meters.
- **Performance:**
  - Load the console JS after the hero paints.
  - When the hero is off-screen (IntersectionObserver), pause the meter loop. Suspend audio if it's playing.
- **Errors:** no console errors or warnings in either theme.

---

## 11. Verify before you push (required)

1. Run `php artisan test` and the frontend build (`npm run build`). Run lint and Pint if they're configured.
2. **Run the whole test suite, not only the homepage.** Report any failure in any feature.
3. **Screenshots** at 360×640, 390×844, 430×932, 768×1024, 1024×768 and 1440×900, in **both light and dark**. On phones, also check the 9a spacing rules. Check that:
   - there are no hard edges or limit lines;
   - there is no gray band at the top of the console;
   - there are no tinted unlit LEDs;
   - the EQ graph shows the grid and curve;
   - the HEAR IT pill is visible.
4. **Audio check:** use Playwright with headless Chrome in real time and `--autoplay-policy=no-user-gesture-required` (virtual time does not run audio). **Drive the real UI** with clicks, mouse drags and the keyboard. Don't set state in code. Read the AnalyserNodes. All of these must pass:
   - HEAR IT starts the AudioContext and the label becomes ON.
   - Every channel has a baseline above 0. PLAYBK and HOST are unmuted first; HOST is measured over 11s because it speaks every 4th bar.
   - MUTE on every channel drops it to 0, and unmuting restores it.
   - A fader dragged to the bottom gives silence; ArrowUp brings it back; dragging up raises the value.
   - SOLO plays only the soloed channel, and solo off restores the band.
   - GAIN knob up raises the level by at least 30%.
   - PAN hard left gives L only; hard right gives R only (measured at the master L/R analysers).
   - Tapping an LCD opens the EQ card. LOW cut drops BASS by at least 50%. HIGH cut removes at least 80% of the AG energy above 2.5 kHz (spectrum check). MID boost raises WL 1 by at least 30%. The graph draws a curve.
   - FX return mute gives silence.
   - The MAIN fader lowers the mix. MAIN MUTE silences everything, and unmuting restores it.
   - The STREAM meter lights with the mix.
   - Each scene button gives the expected channels on and off, and the readout updates.
   - The feedback warning shows when PASTOR is too hot; the challenge completes and the warning clears.
   - The song loops into verse 2 with no gap.
   - Sound OFF suspends the AudioContext, and ON resumes it.
   - Hiding the tab auto-suspends the sound.
   - There are no NaN values and no page or console errors.

   A reference run on `console-reference.html` passes **59 of 59** checks.
5. Check that the console in the dumped DOM has no NaN or non-finite values.

**Push rules:**
- Commit and push to `homepage-hero-redesign` **only if every check passes**.
- **Don't push if anything fails. Tell me what failed even in other features, not only the homepage.** List each failure with the file or test and the error, and what you think the fix is.
- When done, give me a short summary: what changed, the screenshots, the test results and the commit hash.
