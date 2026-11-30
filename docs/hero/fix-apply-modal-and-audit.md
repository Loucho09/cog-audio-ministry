# Fix: "Apply to Join" form on mobile and tablet + full-site bug audit

Branch: `homepage-hero-redesign`. Don't redesign anything. Fix the bugs, then audit the whole site.

---

## 1. The bug I can see

On **desktop**, tapping **APPLY TO JOIN** opens the 3-step form ("STEP 1 OF 3 · About you") correctly.

On **mobile and tablet** it breaks in two ways (screenshots from an iPhone and from Android Chrome on the Codespace URL):

1. **iPhone:** the page dims, but the form sheet is stuck at the very bottom of the screen. Only "STEP 1 OF 3 / About you" peeks out; the fields and the Continue button are off-screen.
2. **Android:** the form renders **in the middle of the page**, inline under "YOUR PATH TO SERVE". The page still scrolls behind it. The dark backdrop covers only part of the page: "CH 07 — Say hello" below is not dimmed.

**Most likely cause:** the modal uses `position: fixed`, but it sits inside an ancestor that has a `transform`, `filter`, `backdrop-filter`, `perspective`, `will-change: transform` or `contain`. That could come from GSAP reveal or ScrollTrigger pinning, a Lenis wrapper, or a section animation. Any of those turns `fixed` into "relative to that ancestor" instead of the screen. Desktop probably works only because the ancestor happens not to be transformed at that breakpoint, or the layout hides the problem there.

First confirm the cause: in DevTools, walk up from the modal element and log every ancestor whose computed `transform`, `filter`, `backdrop-filter`, `perspective`, `will-change` or `contain` is not `none`. Tell me what you found.

---

## 2. How to fix the Apply form

- **Move the modal out of the section.** Use Alpine `x-teleport="body"`, or render it once at the end of the layout, outside every animated or transformed wrapper (including the Lenis and GSAP wrappers).
- **Backdrop:** `fixed inset-0`, with a z-index above the header (put it in a z-index scale in the Tailwind config, e.g. `z-modal: 60`). It covers the **whole** screen, including the header.
  - Tapping the backdrop closes the modal.
  - It uses `rgba(...)` plus a light blur. If `backdrop-filter` is slow on Android, drop the blur.
- **Phone (< 768px):** the form is a **bottom sheet**.
  - `fixed inset-x-0 bottom-0`, `max-height: 90dvh` (fallback `90vh`), `overflow-y: auto`, `overscroll-behavior: contain`, rounded top corners.
  - Bottom padding includes `env(safe-area-inset-bottom)`.
  - It slides up with a transform; use opacity only under `prefers-reduced-motion`.
  - Add a drag handle. Swiping down more than 80px closes it.
- **Tablet (768–1023px):** a centered dialog, `width: min(560px, 92vw)`, `max-height: 85dvh`, scrolling inside.
- **Desktop:** keep the current look. Use the same component for all three; only the layout classes change.
- **Lock the page behind the modal:**
  - Call `lenis.stop()` on open and `lenis.start()` on close.
  - Add `overflow: hidden` to `html` and `body` while it's open.
  - Add `data-lenis-prevent` on the sheet so its own content can scroll.
  - Restore the scroll position on close. The page must not jump to the top.
- **Keyboard on phones:**
  - Every input is at least **16px font-size** (iOS zooms the page when an input is smaller).
  - Don't autofocus the first field on touch devices; it pops the keyboard and shifts the layout. Autofocus on desktop is fine.
  - Use `visualViewport` (or `interactive-widget=resizes-content` in the viewport meta) so the focused field and the Continue button stay above the keyboard. Scroll the focused field into view.
- **Fields:**
  - Full name: `autocomplete="name"`.
  - Mobile: `type="tel"`, `inputmode="tel"`, `autocomplete="tel"`. Validate the PH format (09XX XXX XXXX or +63 9XX XXX XXXX).
  - Email: `type="email"`, `autocomplete="email"`.
  - The placeholder **"0917 123 4567" currently looks like a typed value.** Make placeholders clearly lighter (muted color, about 60% opacity) and write them as "e.g. 0917 123 4567".
  - Inline error messages go under the fields, linked with `aria-describedby`.
- **Continue and Back buttons:** full width on phones. They stay visible at the bottom of the sheet (sticky footer inside the sheet), and the progress bar updates with each step.
- **Role chips ("Sound / FOH & monitors", "Livestream", "Stage / patching", "Recording", "Not sure yet"):**
  - They're `<button>` elements with `aria-pressed`.
  - Tapping one selects it, and the matching role is **pre-selected in the form**.
  - Tapping a chip may also open the form. Pick one behavior and use it on every screen size.
- **Accessibility:**
  - `role="dialog"`, `aria-modal="true"`, `aria-labelledby` set to the step title.
  - Trap focus inside the modal. ESC closes it. Focus returns to the APPLY TO JOIN button after close.
  - Mark the rest of the page `inert` while the modal is open.
- **Submit (step 3) on the server:**
  - Laravel FormRequest validation, matching the client rules.
  - CSRF token, `throttle` middleware (e.g. 5 requests per minute per IP), and a honeypot field.
  - Clear success and error states inside the sheet.
  - Never lose what the user typed: keep it in Alpine state between steps and after a validation error.
- **Every other modal, drawer and fixed element has the same bug risk.** Check and fix them all the same way: the **hamburger menu drawer**, any lightbox on the photo gallery, toasts, and the hero console's EQ card.

---

## 3. Other problems to fix (seen in the screenshots)

- **A big empty gap (about 200px) on phones** between the photo gallery ("Behind the scenes / Outreach day") and "CH 06 — JOIN". Tighten the section spacing on mobile to the same rhythm as the other sections (use one shared spacing scale; no `min-h-screen` on content sections).
- **The Join copy** ("Serve with us", "Pick where you want to start", "Your path to serve") is very low-contrast in dark mode, even without the backdrop. Check WCAG AA (4.5:1 for body text, 3:1 for large text and mono labels) in **both themes**.
- **Gallery photos:** use responsive `srcset`/`sizes` and WebP/AVIF, `loading="lazy"` below the fold, a fixed `aspect-ratio` so nothing jumps while loading, and real `alt` text. The caption bars must stay readable in light mode too.
- **Copy:** "Meet the head" reads oddly. Suggest "Meet the team lead", and ask me before changing it.

---

## 4. Full-site audit: find the errors I haven't seen

Run all of this and **report every problem you find, even outside the homepage**. Fix what is clearly a bug. List anything that's a design or copy decision and ask me about it.

**Viewports:** 360×640, 390×844, 430×932, 768×1024, 1024×768, 1280×800, 1440×900, in **light and dark**. Test with Playwright, and also with Chrome DevTools device mode set to **iPhone (Safari behavior: dvh, safe areas, input zoom)** and **Android Chrome**.

For each viewport and theme, check:

1. **Horizontal overflow:** `document.documentElement.scrollWidth > innerWidth` must be false on every page.
2. **Console:** no errors, warnings, failed requests (404/500), or mixed-content warnings. Check every route, not only `/`.
3. **Fixed and overlay elements** (modals, drawers, sheets, toasts, the sticky header): open each one. Its bounding box must be inside the viewport. `elementFromPoint` at its center must hit the element itself. The backdrop must cover the full viewport. Background scroll must be locked.
4. **Header and navigation:**
   - The hamburger menu opens and closes, and links scroll to the right section with the header offset (`scroll-margin-top`).
   - The menu closes after a link is tapped.
   - The theme toggle works and is remembered across reloads, with no flash of the wrong theme on load.
5. **Forms (Apply and Contact):** client and server validation, error messages, the success state, the throttle, CSRF, and the honeypot. Submitting twice quickly must not create two records.
6. **Tap targets:** at least 44×44px on touch devices. No overlapping clickable areas.
7. **Animations (GSAP / Lenis / ScrollTrigger):**
   - No jank when scrolling on phones, and no content hidden because a reveal never fired (content must be visible without JS, or after ScrollTrigger refreshes on resize and orientation change).
   - `prefers-reduced-motion` is respected.
   - Call `ScrollTrigger.refresh()` after fonts and images load.
8. **Orientation change** (portrait ↔ landscape on phone and tablet): nothing breaks, overlaps or gets stuck. The hero console re-fits.
9. **Hero console:** run the 59-check audio test from `docs/hero/claude-code-full-prompt.md` section 11 again, and make sure the EQ card and console still work after the modal changes.
10. **Images and fonts:** no layout shift (CLS below 0.1). Fonts use `font-display: swap`, and only the weights actually used are preloaded.
11. **Lighthouse (mobile):** Performance, Accessibility, Best Practices and SEO. Report the scores. Fix anything below 90 that is a real bug: missing labels, contrast, image sizes, render-blocking files.
12. **Backend:** run `php artisan test` (the whole suite), `php artisan route:list` (check for broken or duplicate routes), Pint or the linter, and `npm run build` with no warnings. Check that `.env` values aren't exposed to the frontend, and that debug mode is off in the production config.
13. **Security:** run `composer audit` and `npm audit`. Check:
    - rate limits on every form endpoint;
    - mass-assignment protection on models;
    - escaped output (no unescaped `{!! !!}` with user data);
    - file uploads, if any, validated by type and size.

---

## 5. Prove the fix

Add Playwright tests that run on 390×844, 768×1024 and 1440×900:

- Tap APPLY TO JOIN. The dialog is visible, fully inside the viewport, and the backdrop covers the whole screen.
- Scroll attempts don't move the page behind the modal.
- Fill steps 1 to 3, with a validation error shown on a bad mobile number, then submit successfully.
- ESC, backdrop tap and swipe-down (phone) all close it, and focus returns to the button.
- Tapping a role chip pre-selects that role.
- Open and close the hamburger menu, with the same viewport and backdrop checks.

Take before and after screenshots of the Apply form on a phone, a tablet and desktop, in both themes.

---

## 6. Push rules (same as always)

- Commit and push to `homepage-hero-redesign` **only if every check passes**.
- **Don't push if anything fails. Tell me what failed, even in other features, not only the homepage.** For each failure, list the page or test, the error, and the fix you suggest.
- When done, give me a short summary: what you fixed, what you found in the audit (fixed vs. needs my decision), test results, Lighthouse scores, screenshots, and the commit hash.
