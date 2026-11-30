# Equipment in-app scanner tasks
Spec: [[equipment-in-app-scanner]]
Branch: `feature/equipment-scanner` (from `feature/equipment-qr-loans`, or from main after that is merged)
Owner go-ahead 2026-12-01.

- [ ] 1. Code entry first (no package): `/scan` page shell with "Type the code" form, `POST /scan/code`, Form Request, branch-scoped lookup, throttle, "Scan gear" entry points. Tests.
- [ ] 2. Camera: `npm install qr-scanner`, decision note [[package-qr-scanner]], Alpine `equipment-scanner.js` (dynamic import, back camera, `parseLabel` same-origin check, stop on leave/hidden, torch, vibrate), permission/no-camera messages. Tests for `parseLabel` rule.
- [ ] 3. Check + record: `npm run build`, 360px + dark mode, real phone over HTTPS tunnel (Android + iPhone), reviewer, fix, brain update.
