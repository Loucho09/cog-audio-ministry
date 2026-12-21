# Member walkthrough (2026-12-16)

A short guided tour for members in a frosted-glass card with a soft spotlight (owner's design brief: iOS-like glass, restrained, COG colors, phone first).

- **Two tours:** `home` on the member home (welcome, next duty, Duties, Scan, Alerts, the quick tiles, Me, phone notices, end with "Show me Settings") and `settings` on Settings (language, appearance, account, emails, the app, arrival welcome, phone notices, duty alarm, recovery email).
- **When:** each starts by itself once for a member who has not finished or skipped it (`users.tours_done`, JSON list, null = none yet, so existing members see each once too). `?tour=home` or `?tour=settings` starts it again; the Settings "Quick tour" card links to both. Admins and guests never get one.
- **Done:** Finish or Skip posts `POST /walkthrough/{tour}/done` (auth, `throttle:20,1`), which adds the tour to `tours_done`.
- **Steps:** order and words in `App\Support\Walkthrough` and `lang/*/walkthrough.php`; the part of the page each step points at is in `resources/js/walkthrough.js` (`TARGETS`), so the page never repeats a card's marker. A step whose part is not visible (another screen size, a card the member does not have) is left out.
- **Look:** `resources/css/walkthrough.css` (imported by account.css): brand tokens only, light and dark, blur with a solid fallback, 44px buttons, phone card docked bottom (or top when the spotlight is on the bottom tabs) with safe-area room, reduced motion respected.
- **Keys:** Esc skips, arrows move, Tab stays in the card, focus goes back after.
- Tagalog copy is marked for the owner to check. Tests: `tests/Feature/Walkthrough`, `tests/js/walkthrough.test.mjs`.
