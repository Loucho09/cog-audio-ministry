# Equipment in-app scanner
Status: done, merged to local main (not pushed) (2026-12-01, `feature/equipment-scanner`); owner phone check pending
Phase: 6 (v2 of [[equipment-qr-loans]])
Goal: members (and admins) can scan an equipment QR from inside the site with a "Scan gear" button, instead of switching to the phone's camera app. Same result: they land on the item's scan page `/e/{token}`.
Users: member, branch-admin, super-admin (any logged-in user).

## How it works
1. Member taps **Scan gear** (dashboard card + "Borrowed by you" card + user menu).
2. `/scan` opens the back camera in the page (after the browser asks for camera permission).
3. When a QR is read, the page checks it is OUR link: same origin as `APP_URL` and path `/e/{32-char token}`. Anything else → "This is not a COG Audio equipment label", camera keeps scanning. Never opens other URLs (no open redirect / phishing via fake stickers).
4. Valid → short vibrate (if supported) → go to `/e/{token}` → Borrow / Return as today.
5. Camera stops when leaving the page or the tab is hidden.

## Fallbacks
- Camera denied / no camera / not supported → message + **type the code** field.
- Type the code: member types the label's short code (`EQ-0012`) → POST `/scan/code` → redirect to that item's `/e/{token}`.
  - Short code is the item ID, so it is guessable. Rule: code lookup finds only items of the user's own branch (super-admin: all); otherwise "No item with that code in your branch". Throttled (10/min).
- Torch (flashlight) toggle when the phone supports it (dark booth).

## HTTPS note (important)
Browsers only allow the camera on HTTPS or `localhost`. So:
- Production: fine (HTTPS is on the Phase 7 checklist).
- Phone testing on LAN (`http://192.168.x.x`) will NOT open the camera. Test with a HTTPS tunnel (e.g. `cloudflared tunnel --url http://localhost:8000`) or on desktop `localhost` with a webcam. The phone-camera-app flow from v1 still works on plain http.

## Package
- `qr-scanner` (npm, by Nimiq): small, uses the browser's native BarcodeDetector when available, Web Worker fallback otherwise (iOS Safari). Loaded only on `/scan` (Vite dynamic import), never on the homepage. Owner already approved new packages for this feature; confirm this pick. See [[package-qr-scanner]].

## Screens / routes
- `GET /scan` (auth) → `equipment.scanner` (Blade + Alpine component `resources/js/equipment-scanner.js`)
- `POST /scan/code` (auth, throttle 10/min, Form Request) → `equipment.scanner.code`
- Entry points: "Scan gear" button on member and admin dashboards (in or near the "Borrowed by you" card), user menu link.
- UI: full-width camera box with a square viewfinder, console label `CH — Scan`, status line (mono), torch button, "Type the code instead" link. Mobile first, both themes, app brand.

## Data changes
None.

## Permissions
- Logged-in users only. Branch rules stay in `EquipmentLoanService::stateFor` (unchanged).
- Code lookup uses the existing branch scope (`BelongsToBranch` / `visibleTo`), no ad hoc `where('branch_id')`.

## Module interface (proposed)
- JS: `equipmentScanner({ origin })` Alpine component: `start()`, `stop()`, `toggleTorch()`; internal `parseLabel(text): token|null` (pure function, unit-testable).
- PHP: `EquipmentLookup::byShortCode(User $user, string $code): ?EquipmentItem` (or a method on an existing equipment module if one fits better). Controller stays thin.

## Tests
- Feature: guest → login; `/scan` renders for member; code lookup own branch → redirect to `/e/{token}`; other-branch code → error; bad format → validation error; throttle.
- JS `parseLabel`: accepts our URL; rejects other hosts, other paths, `javascript:`, bad token length. (If no JS test runner exists, keep `parseLabel` tiny and mirror the rule in a PHP regex test; do not add a JS test package without asking.)
- Manual: real phone over HTTPS tunnel, Android Chrome + iPhone Safari, dark booth with torch.

## Out of scope
- Stock-check mode (scan many items in a row, update `last_checked_at`): separate v3.
- Scanning anything that is not an equipment label.
- Offline / PWA install.
- Overdue reminders (still in [[Backlog]]).

## Built
- `resources/js/equipment-scanner.js`: Alpine `equipmentScanner({ origin })` with `start()`, `stop()`, `toggleTorch()`. Loads qr-scanner by dynamic import; own chunks (about 16 kB + 44 kB worker), never on other pages.
- `resources/js/equipment/parse-label.js`: `parseLabel(text, origin)` and `labelPath(token, origin)`. Pure functions.
- `app/Services/EquipmentLookup.php`: `byShortCode`; `CODE_PATTERN` shared with `ScanCodeRequest`.
- `resources/views/equipment/scanner.blade.php`: the `/scan` page.

Decisions made while building:
- (a) JS rule tests use Node's built-in `node:test` (no new package) in `tests/js/parse-label.test.mjs`. They run inside the Pest suite via `tests/Feature/Equipment/ParseLabelTest.php` and are skipped if Node is missing.
- (b) Camera auto-starts on page load.
- (c) Camera stops when the tab is hidden or the page is hidden. It resumes on return or on Back (bfcache) only if it was on.
- (d) The camera box shows "No signal" when off. Full status shows in a mono line below.
- (e) Super-admin gets "No item found with that code." instead of "...in your branch".

Tasks: [[equipment-in-app-scanner-tasks]]
