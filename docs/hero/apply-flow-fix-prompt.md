# Fix + redesign: "Apply to Join" (CH 06 — Serve with us)

Branch: `homepage-hero-redesign`. Before you change anything, read:
- the CH 06 Join section Blade partial;
- the Apply modal/sheet component and its Alpine/JS;
- the Lenis + GSAP setup;
- the controller, route and request for the application form.

Keep the site's design language: dark/light tokens, JetBrains Mono labels, Schibsted Grotesk text and the sky-blue accent.

---

## 1. The bug (seen on a real phone and a tablet)

- **Phone:** tapping APPLY TO JOIN opens the sheet, but only the "STEP 1 OF 3 / About you" header peeks in at the bottom. The fields are cut off and can't be reached.
- **Tablet:** the form sits **in the middle of the page flow**, inside the Join section. Only that section gets dimmed. The next section ("CH 07 — Say hello") stays bright, and the page still scrolls behind the form.
- **Desktop:** it works.

**Likely cause:** the modal is rendered inside the Join section. A parent of it has `transform`, `filter`, `backdrop-filter`, `will-change: transform`, `perspective` or `contain` (from GSAP/ScrollTrigger reveals or Lenis). That parent becomes the containing block, so `position: fixed` is relative to the section instead of the screen. `overflow: hidden` on the section then clips the sheet.

**Fix:**
- Render the overlay and the sheet **at the end of `<body>`**:
  - with Alpine, use `<template x-teleport="body">`;
  - or move the component into the main layout and open it with a global event (`$dispatch('apply:open', { role })`).
- **Never put the modal inside an animated or transformed section.**
- Find and list every ancestor of the old modal with transform, filter or contain, so I know what caused it.
- The overlay covers the **whole viewport** (`position: fixed; inset: 0`), above the header (z-index token, e.g. 90 for the overlay, 100 for the sheet).

---

## 2. Other problems to fix (found in the screenshots, plus common mobile issues)

1. **Scroll lock:** while the sheet is open, the page must not scroll.
   - Call `lenis.stop()`, add `overflow: hidden` on `<html>`, and keep the scrollbar gap.
   - On close, call `lenis.start()` and restore the exact scroll position.
2. **Mobile keyboard:**
   - Size the sheet with `dvh`, not `vh`.
   - When an input is focused, scroll it into view inside the sheet body.
   - Use `visualViewport` so the on-screen keyboard never covers the focused field or the footer button.
   - Add `padding-bottom: env(safe-area-inset-bottom)`.
3. **The placeholder looks like a real value.** "0917 123 4567" is as bright as typed text.
   - Use a much lighter placeholder color and "e.g." wording.
   - Add a fixed `+63` prefix, `inputmode="tel"` and `autocomplete="tel-national"`, and auto-format as 917 123 4567.
4. **"Pick where you want to start" chips do nothing useful.** Tapping a chip opens the sheet with that role already selected.
5. **Accessibility:**
   - `role="dialog"`, `aria-modal="true"` and `aria-labelledby`.
   - Focus moves to the first field. Focus stays trapped inside the sheet. **Esc** closes it, and focus returns to the button that opened it.
   - **The Android back button closes the sheet** instead of leaving the page: `history.pushState` on open, `popstate` on close.
6. **Closing with data entered:** if anything is filled in, ask "Leave? Your answers are saved." Save a draft in localStorage, wrapped in try/catch, so reopening restores it. Clear the draft after a successful submit.
7. **Hard lines:** remove the visible border line under the sticky header and the hard caption bars on the photo cards. Use soft fades, per the no-limit-lines rule.
8. **Big empty gap** of about 200px between the photo cards ("Behind the scenes / Outreach day") and CH 06 on tablet. Tighten the section spacing to the same rhythm as the other sections.
9. **Contrast:** the Join heading and body text look grey and washed out. Check WCAG AA, at least 4.5:1, for every text in the Join section in both light and dark mode.
10. **The CONTINUE button is small and left-aligned on tablet.** The footer must be sticky with full-width buttons (see the design below).
11. **Double submit:** disable the button and show "Sending…" while the request is in flight.

---

## 3. New design: friendlier Apply flow (match the mockup I approved)

**Container:**
- **Phone (< 640px):** a bottom sheet, 93dvh tall, with 22px top corners, a drag handle and a slide-up animation (380ms, cubic-bezier(.2,.8,.2,1)). Swiping down on the handle closes it.
- **Tablet and desktop:** a centered modal, max-width 560px and max-height 86dvh, with the same content.
- **Overlay:** `rgba(2,6,15,.62)` plus `backdrop-filter: blur(3px)`. Tapping the overlay closes the sheet, with the same confirm rule as item 6.
- **Header:** "STEP 1 OF 3" in mono, a friendly title, one line of helper text, a round × close button and a 3-part progress bar.
- **Body:** scrolls by itself.
- **Footer:** sticky. It has BACK (outline, 88px) and CONTINUE → (primary, flex 1, 48px tall). CONTINUE is disabled until the step is valid. On the last step the label is **SEND APPLICATION**.

**Step 1 — "Where would you like to serve?"** ("Pick one or more. You can change later.")
- Large tappable cards with an icon, a title, a one-line description and a check circle. Multi-select.
  - Sound / FOH & monitors: "Mix the service the church hears"
  - Livestream: "Run cameras and the online stream"
  - Stage / patching: "Set up mics, cables and stands"
  - Recording: "Capture worship and messages"
  - Not sure yet: "We will help you find your fit"

**Step 2 — "How can we reach you?"** ("So the team lead can message you.")
- **Full name** (required, first and last).
- **Mobile number** (required, +63 prefix, PH mobile 9XXXXXXXXX). Hint: "We will text or Viber you here."
- **Email** (labeled "optional").
- Validate on blur, with friendly messages:
  - "Please add your first and last name."
  - "Use a PH mobile number like 917 123 4567."
  - "That email looks incomplete."
- Error state: a red border plus the message, never only color.

**Step 3 — "When are you free?"** ("Almost done. This helps us plan training.")
- Availability chips, multi-select: Sunday 1st service, Sunday 2nd service, Wednesday prayer, Youth night, Special events.
  - **Use the real service names and times from the site's service-times data if it exists.**
- Experience chips, single-select: Brand new, Some experience, I have served before.
- A note field, optional: "Anything we should know?"

**Success screen:**
- An animated green check.
- "Salamat, {first name}!"
- "Your application is in. A team lead will message you on +63 … within 3 days."
- A "What happens next" list: 01 Meet the head of the audio team after a service · 02 Shadow a volunteer for one Sunday · 03 Start serving with a buddy beside you.
- A **BACK TO SITE** button.

**Light/dark tokens:**

| Token | Dark | Light |
|---|---|---|
| sheet | #111827 | #fff |
| card | #0f172a | #fff |
| border | #243047 | #DDE3EA |
| input bg | #0b1220 | #f8fafc |
| text / muted | #E2E8F0 / #94A3B8 | #0F172A / #64748B |
| placeholder | #5b6779 | #a3aebd |
| accent / selected bg | #38BDF8 / rgba(14,165,233,.12) | #0284C7 / rgba(2,132,199,.08) |

---

## 4. Backend (check what exists, then fix the gaps)

- **FormRequest validation:**
  - roles: array, min 1, from the allowed list;
  - name: required, max 80;
  - mobile: required, regex `^9\d{9}$`, stored as `+639…`;
  - email: nullable, email:rfc;
  - availability: array, min 1;
  - experience: in the 3 values;
  - note: nullable, max 500.
- **Security:** CSRF, `throttle:5,1` on the route, and a honeypot field. Never trust the client.
- **Response:** return JSON for the AJAX submit, with 422 errors mapped back to the right fields in the sheet. If JS fails, the form still posts normally.
- **Storage:** save to the applications/volunteers table (create a migration if there isn't one), and notify the admin/team lead the way the project already does notifications. Ask me before adding any new mail or SMS service.

---

## 5. Test before you push (required)

- **Feature tests:** valid submit, each validation error, throttle, honeypot.
- **Playwright** at 360×640, 390×844, 430×932 (phone), 768×1024 and 1024×768 (tablet) and 1440×900, in **light and dark**:
  - Tap APPLY: the sheet covers the full screen on phones and is a centered modal on tablet/desktop. The overlay covers the whole page, including the header and the next section, and the page does not scroll behind it.
  - Tap a role chip: the sheet opens with that role selected.
  - Complete all 3 steps; the success screen shows the first name and the number.
  - Esc, ×, an overlay tap and the browser back button all close the sheet, and the scroll position is restored.
  - The draft restores after close and reopen.
  - The focused input stays visible with the keyboard open (simulate a shorter viewport height).
  - No console errors.
- Run `php artisan test`, `npm run build` and lint/Pint for **the whole app**.
- Screenshots of the sheet on each size, light and dark.

**Don't push if anything fails. Tell me what failed even in other features, not only the homepage.** If everything passes, push to `homepage-hero-redesign` and send a short summary: the cause you found, what changed, test results, screenshots and the commit hash.
