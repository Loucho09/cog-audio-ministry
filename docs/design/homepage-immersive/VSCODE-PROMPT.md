Build the approved immersive 3D homepage EXACTLY like the reference design, in THIS folder (C:/Users/Loucho/COG_AUDIO-main, git branch `main`).

RULES
- Do NOT commit, merge or push. No new Composer/NPM packages.
- C:/Users/Loucho/COG_AUDIO is another branch with uncommitted work: READ-ONLY. Only copy the reference files out of it (step 0). Never edit, stash or run git commands there.
- The reference file is the single source of truth: C:/Users/Loucho/COG_AUDIO/docs/design/homepage-immersive/3d.html (owner-approved 2026-12-08). Copy its CSS values, shader code, numbers and markup structure exactly. Do not redesign, "improve", rename colours or round numbers. If something in the reference can't be ported 1:1, stop and tell me instead of guessing.
- Keep all real data and behaviour from the Laravel app (HomeController data, next service, schedule, notices, churches, gallery, team flag, join form, contact config). The reference uses sample text in places; the app's real data wins, the reference's layout and styling win.
- If a fix fails twice in a row, stop and explain.

STEP 0: sync the reference
- Copy C:/Users/Loucho/COG_AUDIO/docs/design/homepage-immersive/3d.html over C:/Users/Loucho/COG_AUDIO-main/docs/design/homepage-immersive/3d.html (and copy this VSCODE-PROMPT.md and the churches/ image folder too). The copy in COG_AUDIO-main is an OLDER design; the current code was built from it.
- Read the whole new 3d.html first. Then read the current immersive code: resources/views/welcome.blade.php, resources/views/components/immersive/*, resources/css/immersive.css, resources/js/immersive/index.js, resources/js/immersive/scene.js.
- Write a short gap list (reference vs current code) before editing.

STEP 1: baseline
- ./vendor/bin/pint config/ministry.php
- npm run build (must succeed)
- php artisan test. Known on main before this work: 2 real failures (GalleryUploadTest "uploads jpg, png and webp images" a.png; MemberAnnouncementsTest "lists pinned first then newest and caps at five"). Don't fix those; no NEW failures allowed.

STEP 2: port these approved changes (all values are in the reference; this list is so nothing is missed)

A. Hero (phone and all sizes)
- No "3D design preview · not live" tag anywhere.
- Layout 1: copy on top (next service line, COG Audio wordmark, tagline, Psalm 150:6 verse), cross in the middle, buttons at the bottom.
- Under 768px: hide the "16 CH · Live mix" / "Scene 01" readout pills. Buttons stack full width: Join the team, then Service times (Service times: radius 8px, min-height 52px, full width). The reference rules are `.ctas .btn{...}` and the `@media(max-width:767px){.hero .readout{display:none}...}` block.
- Join the team button = the reference `.jbtn` (running light + OPEN): markup, every `--j*` variable for light and `html.dark`, conic-gradient twin comets (4s lap, 1.3s on hover/focus), OPEN segment with pulse, "Join the team" -> "Apply now" label roll (Apply now is aria-hidden), arrow slide, gold fill on hover/focus, focus ring, dark-only halo, full width under 640px. OWNER DECISION: this button stays animated even with prefers-reduced-motion (record in brain/Decisions/homepage-immersive-3d.md). No CLOSED state, no new config flag. It opens the existing join form, /join fallback kept.

B. The cross, beam and spectrum (scene.js)
- No cursor "push" effect at all: in the point shader `float md = 0.;` and the `gl_Position.xy += ... md ...` line removed (camera parallax stays).
- Cross points: `CROSS_Y = 3.3`, `CROSS_S = .85`, dense cloud generation exactly as the reference (8% core gauss .22/.16, 58% vertical gauss .085, rest crossbar gauss .075; z -6.5).
- Per-device cross scale uniform `uCS` in the vertex shader (scale around (0, CROSS_Y), only for cross points). Values: phone (<768px) 2.1*.85, tablet (768-1179px) 1.6*1.05, desktop (>=1180px) 1.7. Applied on resize (`applyCross()`); the hero beam's scale.x follows uCS.
- Hero vertical beam: second beam mesh (PlaneGeometry .9 x 16) at (0, CROSS_Y, -6.7), opacity uO = heroOn * (dark .65 / light .5), where heroOn = max(0, 1 - uS*1.6).
- EQ spectrum through the crossbar: 64 thin bar meshes across x -7..7 at y CROSS_Y, z -6.55, width .08, shared shader (linear vertical fade, gold per theme); uO = heroOn * (dark .3 / light .24); targets refresh every 40ms, smoothing k = 1 - .74^(dt*60); height = level * 1.45 * CROSS_S * uCS; reduced motion = still bars. Additive blending in dark, normal in light (switched in applyTheme with the other materials).
- crossScreen(): projects (0, CROSS_Y, -6.5) to screen for the theme switch origin.

C. Theme switch (homepage only; other pages keep the normal toggle)
- Smooth reveal ONLY: no flash overlay, no channel cascade, no colour-fade blink.
- Native View Transitions: `@property --tr` (length), `::view-transition-old/new(root){animation:none;mix-blend-mode:normal}`, new view z-index 2 with the radial mask from (--tx, --ty): `#000 calc(var(--tr) - 90px), transparent calc(var(--tr) + 60px)`.
- Animate on `::view-transition-new(root)`: --tr 0 -> (farthest corner + 100px) and filter blur(6px) -> blur(0), 500ms, cubic-bezier(.3,.6,.2,1), `fill: 'forwards'` (without it the last frame snaps back to the old theme = blink).
- At the end of the scene's applyTheme, call `renderer.render(scene, camera)` so the 3D canvas already shows the new colours when the reveal starts (no old-theme 3D frame inside the circle).
- Origin = the cross on screen when scrollY < 0.5 viewport, otherwise the toggle button centre.
- `html.vt` class during the transition disables all CSS transitions (this is what stops the blink). Theme applied with no uLight tween (snap) inside the transition.
- Ignore clicks while running. Theme still saved like today.
- Fallback (prefers-reduced-motion or no startViewTransition): 0.4s crossfade (`tfade`).

D. Roomy cards (all sections after the hero)
- `.ch` sections: min-height 0, padding 45px var(--pad) (22px 14px under 768px), centred, text left-aligned everywhere.
- Cards: max-width 1120px, width 100%, padding clamp(22px,3.4vw,44px) (22px on phones).
- Glass: --panel light rgba(250,248,243,.5) / dark rgba(6,9,18,.5); backdrop-filter blur(1.1px).
- Text guard (required, keeps text readable at 50%): text-shadow `0 0 12px var(--bg), 0 0 3px var(--bg)` on card text (not inside the next-service box); inside cards --muted light #4B5563 / dark #A3ABB9; inner boxes --chip light rgba(250,248,243,.7) / dark rgba(6,9,18,.62).
- Columns (`.cols` 1.15fr / 1fr, `.cols.end` aligns bottom): About (left: heading, John 1:1, text; right: stats + Vision/Mission), Hearing and His praise (verse block left, paragraph right), Join (left: text, role chips, Apply; right: the 3 steps as boxes).
- What we do: 5 role boxes in a row (3 at <1024px, 1 at <768px). Services: next-service card 1fr + 4 weekly boxes 2fr (stack <1024px, 2x2). Churches: 4 across (2 at <1024px). Gallery: 2fr 1fr 1fr with the first photo spanning 2 rows (2 columns on phones, first full width). Notices 3 across, Team 4 across, Contact 3 across as already styled.
- The 3D background animation (chapter shapes, morphing, camera moves) stays exactly as in the reference and shows through the glass and in the gaps.

E. Churches section = "map of light + live preview" (approved 2026-12-08; reference markup `.cmap`, CSS block "Churches: map of light", and the last <script> in 3d.html)
- Copy the logos: C:/Users/Loucho/COG_AUDIO/docs/design/homepage-immersive/churches/{trece,silang,jabez}.webp -> public/images/churches/. COG Dasma uses public/images/cog-church-logo-256.png until the owner sends its image (crop 0,0,256; the others crop 245,80,600).
- Left: real OpenStreetMap map (tiles from tile.openstreetmap.org drawn on a canvas, exact Web Mercator positions, auto-fit to all branches, 460px tall / 340px under 860px), dark mode = canvas filter `invert(.92) hue-rotate(180deg) saturate(.6) brightness(.9)`, light = `saturate(.85)`. "© OpenStreetMap contributors" link bottom-right (11px). Each branch = round logo pin (r 19, selected 26) with gold glow pulse, name pill under it; dashed gold lines of light from the main branch to each other branch with a moving glow dot. Reduced motion: no pulse/dot. Animate only while on screen (IntersectionObserver). Below the map: one chip button per branch (logo + name, aria-pressed).
- Right: live Google map iframe of the selected branch (`https://maps.google.com/maps?q=LAT,LNG&z=16&t=m&output=embed`, no API key, loading=lazy; dark mode uses the night filter) + box with the branch logo (96px), tag (Main church / Church), name, address and a "Get directions →" link to the branch's Google Maps link (new tab, rel=noopener). Main branch selected first. Tap a pin or a chip to switch.
- Data comes from the `branches` table, not hardcoded (more branches can be added). Real values (from the owner's Google Maps links):
  COG Dasma (main): Marilag Subdivision, Aguinaldo Hwy, Dasmariñas, 4114 Cavite · 14.3295571, 120.9408217 · https://maps.app.goo.gl/jUnUeLnz5ohavA9U7
  Trece: Trece Martires–Indang Rd, Trece Martires City, 4109 Cavite · 14.2807427, 120.8686719 · https://maps.app.goo.gl/4ZhsVWCymt7yMJGw7
  Silang: Emilio Aguinaldo Hwy, Lucsuhin, Silang, 4118 Cavite · 14.2429345, 120.9738057 · https://maps.app.goo.gl/tEmAFF33bN87je6h6
  Jabez: Km. 36 Governor's Drive, Brgy. IV, Sampaloc, Dasmariñas, Cavite · 14.2974655, 120.9657564 · https://maps.app.goo.gl/C1wY2PbsqGjdknTM9
- SCHEMA CHANGE = ASK FIRST: if `branches` lacks latitude/longitude/map link/logo columns, STOP and show me the proposed migration (nullable `latitude` decimal(10,7), `longitude` decimal(10,7), `map_url`, `logo_path`, all in $fillable, validated in the Filament Branch form: lat -90..90, lng -180..180, map_url must be https) before running it. Fill the 4 branches in the seeder. A branch without coordinates is left off the map but still shown as a chip with its address.
- Escape all branch values in Blade; pass the branch data to JS as data-* attributes on the chips (like the reference) or @json, never raw HTML. If the app has a Content-Security-Policy, allow img-src tile.openstreetmap.org and frame-src maps.google.com / www.google.com.
- Record in brain/Decisions/homepage-immersive-3d.md: OpenStreetMap tiles (free, attribution required; heavy traffic would need a paid tile provider) and keyless Google embeds.

STEP 3: tests
- Update/add Pest tests: hero has the Join button with OPEN and points to the join form / /join; homepage has the theme-switch hook and /login does not; the old preview tag text is absent; sections render with real data (next service, 4 churches, vision/mission text); churches section shows each branch chip with name, address, Google Maps link and coordinates from the database, escaped. Pint clean.
- npm run build, then full php artisan test: no new failures beyond the 2 known.

STEP 4: visual check against the reference (this is the "no missed design" gate)
- Serve the reference: python -m http.server 8765 from C:/Users/Loucho/COG_AUDIO-main and open http://localhost:8765/docs/design/homepage-immersive/3d.html.
- Serve the app: php artisan serve --port=8010 (SQLite main-preview.sqlite, already seeded), open http://127.0.0.1:8010 signed out.
- Compare side by side at 375x812, 768x1024 and 1440x900, in light AND dark: hero (cross size, beam, EQ bars, buttons, no pills on phone, no preview tag), every section (widths, columns, glass, readable text), theme switch both ways (from the cross at the top, from the toggle when scrolled), Join button (lights, hover fill, label roll, focus ring), join form opens and submits, churches map (all 4 logos at the right places, tap pin/chip switches the live Google map, light + dark), no horizontal scroll, no console errors. Fix every difference. List anything that intentionally differs (real data vs sample text only).
- Also open /login and /join: unchanged, normal theme toggle. Stop both servers when done.

STEP 5: review and notes
- Run the `reviewer` subagent on all changed files (bugs, security, Laravel conventions, other pages unaffected). Fix real issues.
- Use `brain-keeper` to update brain/Features/homepage-immersive.md (status + the specs above), brain/Decisions/homepage-immersive-3d.md (reduced-motion exception for the Join button; theme switch; roomy cards) and brain/Roadmap.md.

STEP 6: report
- Test counts vs baseline, build result, the gap list and what was fixed, reviewer findings, screenshots compared, anything left as TODO. Leave everything uncommitted for me to check.
