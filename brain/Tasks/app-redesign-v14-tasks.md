# App redesign V14 tasks
Spec: [[app-redesign-v14]] · Decision: [[app-redesign-v14-mix]]
Rule per slice: <=5 files where possible, `php artisan test` green, pint, build, commit, update owner + log, wait for go-ahead.

- [x] S1 Decision file + tokens (radius, shadows, motion) in `tokens.css` + Tailwind keys
- [x] S2 Shared components: `x-app-shell`, `x-pill-nav`, `x-icon-rail`, `x-bottom-tabs`, `x-stat-tile`, `x-toggle-row`, `x-sheet`; update `x-card`, `x-button`, `x-skeleton` (may split S2a shell / S2b tiles+toggles+sheet)
- [x] S3 Theme circle wipe (site + admin)
- [x] S4a Member dashboard
- [x] S4b Notifications
- [x] S4c Profile / Settings / Change password
- [x] S4d Scan + Equipment item
- [x] S4e Confirm password + Verify email
- [x] S5a Roster board (desktop drag, phone sheet)
- [x] S5b QR labels (screen only, print unchanged)
- [x] S6a Filament panel provider + admin-skin tokens
- [ ] S6b Overview
- [ ] S6c List pages
- [ ] S6d Create / Edit / View forms
- [ ] S6e Reports
- [ ] S7 Final QA (screenshots 390/834/1440 light+dark, 360 no h-scroll, web design guidelines audit, reviewer, brain-keeper)
