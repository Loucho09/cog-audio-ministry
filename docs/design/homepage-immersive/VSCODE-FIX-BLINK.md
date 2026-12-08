Fix the blink when switching light/dark on the immersive homepage, in THIS folder (C:/Users/Loucho/COG_AUDIO-main, branch `main`). Do NOT commit, merge or push. No new packages. C:/Users/Loucho/COG_AUDIO is READ-ONLY (only read the reference file from it).

Reference (owner-approved, already fixed): C:/Users/Loucho/COG_AUDIO/docs/design/homepage-immersive/3d.html. Copy it over C:/Users/Loucho/COG_AUDIO-main/docs/design/homepage-immersive/3d.html first, then match the theme switch code to it exactly.

The owner wants ONLY a smooth reveal: soft light grows out of the cross in 0.5s with a slight blur. No flash, no cascade, no blink at the start or end, both directions (light->dark and dark->light).

Find and fix every blink cause in the homepage theme switch (resources/js/immersive/index.js, scene.js, resources/css/immersive.css):
1. End-of-reveal blink: the WAAPI animation on `::view-transition-new(root)` must use `fill: 'forwards'`. Without it, when the 500ms animation ends the mask radius snaps back to 0 for a frame and the old theme flashes before the View Transition is torn down.
2. Stale 3D frame: at the end of the scene's applyTheme (after clear colour, uniforms, blending and star colour are set), call `renderer.render(scene, camera)` synchronously, so the new view's canvas already has new-theme colours when the reveal starts. Inside the transition, snap uLight (no tween).
3. Colour-fade blink: add the `vt` class to <html> BEFORE document.startViewTransition, with CSS `html.vt *,html.vt *::before,html.vt *::after{transition:none!important}`; remove it in `vt.finished.finally(...)`. Body/panel/bar colour transitions must not run inside the new view.
4. Default cross-fade: `::view-transition-old(root),::view-transition-new(root){animation:none;mix-blend-mode:normal}` and `::view-transition-new(root){z-index:2}` so the browser's own fade never runs.
5. Mask and blur exactly as the reference: `@property --tr{syntax:'<length>';inherits:true;initial-value:0px}`; new view mask `radial-gradient(circle at var(--tx) var(--ty), #000 calc(var(--tr) - 90px), transparent calc(var(--tr) + 60px))` (with -webkit-mask-image); animate `--tr: 0px -> (distance to farthest corner + 100px)` and `filter: blur(6px) -> blur(0px)`, 500ms, cubic-bezier(.3,.6,.2,1). Origin --tx/--ty = the cross on screen when scrollY < half the viewport, else the toggle button centre.
6. No flash overlay element and no section cascade anywhere (remove any leftovers: .tflash, .pw, card colour freezing).
7. Lock: ignore toggle clicks until vt.finished. Fallback when prefers-reduced-motion or no startViewTransition: plain 0.4s crossfade (`tfade`), no View Transition.
8. Make sure nothing else changes theme twice per click (only one listener on the toggle; the shared site toggle must not also fire on the homepage).

Verify:
- npm run build; php artisan test (no new failures beyond the 2 known on main: GalleryUploadTest a.png, MemberAnnouncementsTest pinned/caps). Pint clean.
- php artisan serve --port=8010, open http://127.0.0.1:8010 signed out with the browser window fully visible (hidden tabs pause animation and give false results). Switch theme 10 times each way at 375px, 768px and 1440px, at the top (origin = cross) and scrolled down (origin = toggle). Record frames (Playwright trace or a rAF log of `getComputedStyle(document.documentElement,'::view-transition-new(root)').getPropertyValue('--tr')`): the radius must only grow, never drop back to 0 before the transition ends, and no frame may show the old theme after the reveal starts. No console errors.
- Check /login and /join still switch theme normally.
- Run the `reviewer` subagent on the changed files; fix real issues. Update brain/Features/homepage-immersive.md (theme switch section) with `brain-keeper`.
- Report what caused the blink, what you changed, and the test results. Leave everything uncommitted.
