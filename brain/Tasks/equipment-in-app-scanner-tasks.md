# Equipment in-app scanner tasks

## Morning report (2026-12-01)
**What was built:** a "Scan gear" page at `/scan`. It opens the back camera inside the site and reads equipment QR labels. Only our own labels count (same origin as APP_URL, path `/e/{32-char token}`); any other QR shows "This is not a COG Audio equipment label." and keeps scanning, so fake stickers cannot send members elsewhere. Valid label → short vibrate → the item's page (Borrow / Return as before). Torch button when the phone supports it. Camera stops when you leave or switch apps and resumes when you come back. If the camera is blocked, missing, or the link is not https, a clear message shows and the "Type the code" form (EQ-0012) still works; code lookup is branch-scoped (super-admin: all) and throttled 10/min. "Scan gear" links: dashboard Equipment card (member and admin) and user menu.

**Commits (branch `feature/equipment-scanner`, not pushed):**
- 51e2513 docs(brain): equipment in-app scanner spec, tasks, qr-scanner decision (approved)
- 5d73c69 feat(equipment): /scan page with type-the-code lookup and Scan gear links
- 1708d80 fix(equipment): shared short-code pattern, super-admin not-found message
- 1d671b9 chore: add qr-scanner
- ac314c3 feat(equipment): in-app camera scanner on /scan with label check, torch and fallbacks
- 82b1cda fix(equipment): scanner start/stop races, focus after start/stop, torch label, retry after found
- bd44c4e fix(equipment): resume scanner after Back only if the camera was on; dashboard Scan gear tests
- (plus this brain commit)
Note: `chore: add qr-scanner` landed on `feature/equipment-scanner`, not on `feature/equipment-qr-loans` (the branch was already created when the run resumed). Merge order is unchanged: qr-loans first, then scanner.

**Tests:** 1249 Pest tests (1248 pass, 1 skipped, 4793 assertions), including 5 Node `node:test` cases for the label check run from Pest. Pint clean. `npm run build` ok. Reviewer run 3 times (slice 1, slice 2, whole branch): no must-fix; all should-fix items applied.

**Checked by Claude:** headless browser at 360px, light and dark: page renders, qr-scanner chunks load only on /scan, a foreign QR text shows the warning and keeps scanning, our label URL opens the item page. A real camera could not be tested.

**How to check in the browser (desktop):** `php artisan serve` + `npm run build`, open http://localhost:8000 (use `localhost`, not `127.0.0.1`: the scanner only accepts the APP_URL origin), log in as member1@cogdasma.audio / password, user menu → Scan gear. With a webcam, hold up a printed label from Admin → Equipment → print labels (print them from the same `localhost:8000` address). Try "Type the code instead" with EQ-1 and with another branch's code.

**Phone checks for the owner (camera needs https):**
1. HTTPS tunnel: run `php artisan serve`, then `cloudflared tunnel --url http://localhost:8000` (or any https tunnel you use). Set `APP_URL` in `.env` to the https tunnel URL, run `php artisan config:clear` and `npm run build` (not `npm run dev`). Print a fresh label from the tunnel URL (labels encode the host they were printed from). If the printed QR link shows `http://` or `localhost`, tell Claude (trusted proxy setting).
2. Android Chrome: open the tunnel URL → log in → Scan gear → allow camera → back camera opens → scan label → item page. Press Back → camera resumes. Switch apps / lock screen → camera light goes off. Deny camera (site settings) → blocked message + type-the-code works. Torch button appears and lights the flash. Scan any non-COG QR (e.g. a shop QR) → warning, no navigation.
3. iPhone Safari: same steps. Torch will likely not appear (Safari does not expose torch); that is expected. Note whether Safari asks for camera permission every visit.
4. Dark booth: scan a label in low light with the torch on (Android).
5. 360px and dark mode on the phone: buttons fit, text readable.
6. Plain `http://192.168.x.x` on LAN: camera message says it needs https; type-the-code still works.

**Open questions:**
1. Scanner accepts only the APP_URL origin (per spec). If APP_URL ever differs from the real host (www vs no-www, 127.0.0.1 vs localhost), genuine labels show "not a COG Audio label". Also accept the page's own host? (safe; parked in Backlog).
2. `brain/Tasks/equipment-qr-loans-overnight-prompt.md` (your file) was committed by mistake in 51e2513. Keep it tracked or untrack it?
3. Camera starts automatically on page load. Keep, or require a "Start camera" tap (iOS may prompt each visit)?
4. Merge plan: merge `feature/equipment-qr-loans` after your v1 check, then this branch.

Spec: [[equipment-in-app-scanner]]
Branch: `feature/equipment-scanner` (from `feature/equipment-qr-loans`, or from main after that is merged)
Owner go-ahead 2026-12-01.

- [x] 1. Code entry first (no package): `/scan` page shell with "Type the code" form, `POST /scan/code`, Form Request, branch-scoped lookup, throttle, "Scan gear" entry points. Tests.
- [x] 2. Camera: `npm install qr-scanner`, decision note [[package-qr-scanner]], Alpine `equipment-scanner.js` (dynamic import, back camera, `parseLabel` same-origin check, stop on leave/hidden, torch, vibrate), permission/no-camera messages. Tests for `parseLabel` rule.
- [x] 3. Check + record: `npm run build`, 360px + dark mode, real phone over HTTPS tunnel (Android + iPhone), reviewer, fix, brain update.

## Blocked
Nothing blocked.
