# Overnight prompt: equipment QR loans
Paste into Claude Code. Spec: [[equipment-qr-loans]]

```
New feature: Equipment QR borrow and return (Phase 6). I'm asleep: run unattended.

Read: CLAUDE.md, brain/00-Index.md, brain/Features/equipment-qr-loans.md,
brain/Tasks/equipment-qr-loans-tasks.md, brain/Decisions/package-php-qrcode.md.

Pre-approved by owner (no need to wait):
- The module interface and both tables exactly as in the spec.
- Owner answers: no due date by default (admin may set one); own-branch items only; admins can borrow.
- chillerlan/php-qrcode in slice 5.

Steps:
1. If the working tree is not clean or the homepage audit branch is unfinished: write the reason in brain/Tasks/equipment-qr-loans-tasks.md and STOP.
2. Create branch feature/equipment-qr-loans from main.
3. For slices 1→5, in order: build → php artisan test → pint → commit → reviewer → fix → commit → tick task.
4. STOP right away if: a test fails and you can't fix it in 2 tries, the spec doesn't cover something, or you need anything not in the spec. Write the problem in the tasks file under "Blocked".
5. Never push, never delete files, never touch auth/roles beyond the new policies.
6. At the end, write a "Morning report" at the top of the tasks file: what was built, commits, tests count, how to check in the browser, open questions.
```
