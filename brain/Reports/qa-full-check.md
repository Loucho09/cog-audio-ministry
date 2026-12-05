# Full QA check: final report

Follow-up: [[prod-rehearsal-2026-12-05]]

Run: 2026-12-04 18:12 to 2026-12-05, brief `docs/full-qa-prompt.md`. Progress log: [[qa-full-progress]].

## 1. Verdict
**Yes.** Every feature for every role works in tests and in the browser sweep. No must-fix items are open. Branch `qa/full-check`, last code commit `2fa1ea1`, with the brain commit on top. Started from `ed6e3d6`. Nothing has been merged or pushed.

## 2. Step 0: uncommitted work found
- `feature/duty-response-alerts` held uncommitted work:
  - duty response alerts
  - live notification pop-up
  - the More sheet change
- All three are committed together as `ed6e3d6`. They share files, so they could not be split cleanly. **NEEDS OWNER CONFIRMATION.**
- `qa/full-check` was created from that commit. All QA fixes are on it.
- During the run, a session break left one step-4 slice uncommitted (the sticker link fix). It was tested, then committed as `1e245a4`.

## 3. Bugs found and fixed
| Feature | Bug | Severity | Commit |
|---|---|---|---|
| Permissions | Super-admin could act as a member, for example delete another member's availability entry, or answer, swap or cover their duty | high | 53fafbb, 35a99a1 |
| Sign-in / privacy | After logout, Back showed the cached member dashboard (name, duties) on a shared phone | high | 8c5cf6b, bbb34e9 |
| Join / login / profile | Array values in email or name fields caused a 500 error | medium | 2cd18f6, bbb34e9 |
| Login throttle | Login request and rate limiter built the throttle key differently; now one shared helper | medium | bbb34e9 |
| Week board | `?week[]=` in the URL caused a 500 error | medium | 6978bc4 |
| Duty reminders | Said "tomorrow" for a duty later the same day; the day word was decided at send time and in-app text was English only | medium | 65c9595, 36672eb |
| Live notifications | Escape did not close the toast on admin pages | low | 9cf9d89, 1b53b43 |
| Duty replies | "Send message" aria-label did not contain the visible text (axe serious) | low | f1a6780 |
| Notification bell | Label did not match the visible "9+" badge (axe serious) | low | a2d7cc4 |
| Admin home | Recent activity links below 44px tap height on phone and tablet | low | 527a4fa |
| Admin | Breadcrumb back link 16px tall on touch screens | low | 1f055f7 |
| Admin | Filament inputs, checkboxes and switches too small to tap; switch tap area could cover its label | low | f1bbd12, 425a1cf |
| Reports | Said "1 duties" and "1 people" | low | 5064c9a |
| Availability | Date errors showed as a list above the form instead of under the field | low | 274340d |
| Gear stickers | A broken or hand-edited sticker link redirected silently | low | 1e245a4 |
| Admin a11y | Join application placeholder text contrast was 2.63:1; gallery thumbnail link had no accessible name | low | 2fa1ea1 |

Edge tests added (no new bugs found): 1ff4334 (security), 44572cd (notifications), plus `tests/Feature/QaFull/*`.

## 4. UI/UX changes
Full audit table: `brain/Reports/qa-full/ui-audit.md`.

Screenshots are in `brain/Reports/qa-full/screenshots/`: 112 PNGs at 360px and 1440px, light and dark. They are local only, because `*.png` under `brain/Reports` is gitignored. Look for `4-*-before-*` and `4-*-after-*`.

**Member side:**
- Availability errors show under each field and use the Glossary words (274340d).
- Buttons and inputs use the flat Simple UX kit style (8c1836e).
- Profile, notifications and modal cards are flat with `rounded-console` (4d91b53).
- Member menu, sign-in card and dropdown use `rounded-console` (cb85689, c506907).
- Profile copy is plain and warm instead of the starter-kit text (73d7c48).
- Gear button says "Bring back" and the sticker sheet says "Gear stickers" (a11b63c).
- Switch knobs in dark mode use the navy-safe ink token, with no shadow (9dd0537).

**Admin side:**
- Filament tap targets are 44px, and list titles are capitalised (f1bbd12, 425a1cf).
- Gear list uses the Glossary words: "Mark brought back" and "Print gear stickers" (62a3a0c).
- Roster says "Create this month's services", "Default spots" and "Duty removed" (a672bc0).
- Skip link uses `rounded-console` (9dd0537).
- Placeholder text contrast and the gallery thumbnail alt text are fixed (2fa1ea1).

## 5. Checks
- **Pest:** 2142 tests, 2140 pass, 2 skipped (final run after `2fa1ea1`). The run started at 1973.
- **Pint, build, composer audit, npm audit:** all clean.
- **E2E:**
  - `release_sweep.py` was rewritten to cover the inventory pages for 4 roles x 3 sizes x 2 themes: 840 page loads, 0 problems.
  - `release_flows.py` 12/12, `join_modal.py` 388/388, `auth_redirect.py` 33/33.
- **axe:** 0 serious or critical on every page and size.
- **Lighthouse** (local, so indicative only; full table in `brain/Reports/qa-full/step5-checks.md`):

| Page | Perf mobile/desktop | A11y | Best practices | SEO |
|---|---|---|---|---|
| Homepage | 70 / 96 | 97 | 100 | 69 |
| Member home | 100 / 100 | 100 | 100 | 66 |
| Admin home | 98–99 / 100 | 100 | 100 | 54–63 |

- SEO is below 100 only because of `is-crawlable`: non-production robots and noindex on signed-in pages. This is intended.
- Homepage a11y 97 comes from the hero console keys, an intentional brand exception.
- Homepage mobile performance is the hero three.js cost, the same as release v1. Remeasure it on the real host.
- **Reviewer:** run after every area, plus a final pass over `ed6e3d6...qa/full-check`. No must-fix items. Every should-fix was either fixed (425a1cf) or parked in the Backlog.

## 6. Not fixed / BLOCKED
Nothing is BLOCKED. Known leftovers:
- **`release_flows.py` cannot run again yet.** It used up the last pending Dasma application in the scratch SQLite DB. Fix: reseed that scratch DB before the next run.
- **Two small local Node helper processes may still be running** on ports :8090 and :8091 (gzip proxies used for Lighthouse). They are harmless; closing the terminal or a reboot clears them.

## 7. Decisions that need your OK
The full checklist with tick boxes is in `brain/Decisions/qa-full-decisions.md` ("Run-wide checklist"). Short version:
1. `ed6e3d6` contains three features in one commit.
2. QA database name is `cog_audio_test_qa`.
3. Super-admin can no longer answer, swap or cover duties, or edit availability, as another member (403). Ops note: the ability names in `Gate::before` are string-matched.
4. Reminder wording uses "today" or "tomorrow".
5. Escape closes only the pop-up; the bell and menu have `aria-haspopup`.
6. "Send message" label wording.
7. Signed-in pages send `Cache-Control: no-store, private`. The trade-off is no instant Back/Forward restore.
8. Bell label says "9+ unread".
9. Availability errors show under each field.
10. Gear, roster and button wording ("Bring back", "Gear stickers", "Create this month's services", "Default spots", "Duty removed").
11. Switch knob colour and the `rounded-console` everywhere changes.
12. Tagalog TODOs: `live` strings, report plurals, and `gear.stickers_pick`.
13. Clashes kept, not changed:
    - Filament menu words ("Join applications", "Covers & swaps") differ from the Glossary.
    - The site preview banner is amber, while the Simple UX principles say no amber.

## 8. Backlog ideas (not built)
See `brain/Tasks/Backlog.md`, sections "Parked from QA step 3A / 3D / step 4 UI / final review":
- **One confirm style.** "Remove this date?" and "I can't" use the browser confirm box, while "Delete account" uses the shared modal.
- **Filament table rows on phones** repeat 18–24px links.
- **Profile and layout strings** are missing from `lang/tl.json`.
- **Unused partial:** `partials/dashboard-borrowed.blade.php` (delete it with your OK).
- **Filament menu wording vs the Glossary** (decide which wins).
- **Dead Filament export/import routes** return a 500 error.
- **`EquipmentLabelController` depends on Filament.** Move the logic behind a small service.
- **`ux-button` primary uses `text-white`** instead of a theme token.
- **CSV exports:** check that they send `Cache-Control: private`.
- **A real browser 419 check** belongs in the production smoke test.
- **Remove this Backlog line:** "Labels link with bad ids redirects silently" (fixed in 1e245a4).

## 9. Next: check in the browser, in this order
1. **Sign-in and logout.** Log in as a member, log out, then press Back: the login page should show, not the dashboard.
2. **Member home on a phone (360px), light and dark:** availability form errors, the gear "Bring back" button, and the switches in Settings.
3. **Admin as branch-admin.**
   - Week board, then "Create this month's services".
   - Gear list, then "Print gear stickers". Also edit the sticker URL by hand: you should land on the gear list with a message.
4. **Live notifications.** In two browsers, a member answers a duty and the admin sees the toast. Escape closes it on `/admin`.
5. **Super-admin.** Try to answer another member's duty: it should be blocked (403). Admin tools still work.
6. **Join application detail:** placeholder text is readable. Gallery list as super-admin.
7. **Tagalog:** switch the language and check the TODO strings.
8. **Then decide:** tick the decisions in section 7, and merge `qa/full-check` yourself if you are happy.
