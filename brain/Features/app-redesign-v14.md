# App redesign "V14 mix"
Status: done (built and reviewed 2026-12-08; awaiting owner browser check + merge)
Phase: 7 (post-launch polish; restyle only)
Goal: Restyle every logged-in member page and the whole admin panel to the layout and motion of the "Dashboard V14" reference video, in COG brand colors. Phone must feel like an app (bottom tab bar, sheets, big tap targets).
Users: member | branch-admin | super-admin
Screens / routes:
- Member: `/dashboard`, `/notifications`, `/profile`, `/settings`, `/change-password`, `/scan`, `/e/{qr_token}`, `/confirm-password`, `/verify-email`
- Admin outside Filament: `/roster`, `/admin/equipment/labels` (screen only, print stylesheet untouched)
- Filament `/admin`: panel shell (collapsible icon rail, pill topbar), Overview, Reports, all list pages, create/edit/view forms
Data changes (tables, columns): none
Permissions: none changed (no routes, policies or logic touched)
Out of scope: public homepage + hero, mail templates, `.ics`, any logic/routes/permissions/database, new packages, publishing Filament views (ask first if unavoidable)
Tasks: [[app-redesign-v14-tasks]]
Notes / decisions: [[app-redesign-v14-mix]], [[admin-panel-skin-no-tailwind4]], [[member-dashboard-b]]
Brief: `docs/app-redesign-v14-prompt.md`. References: `docs/design/app-redesign-v14/reference/`. Screenshots: `docs/design/app-redesign-v14/built/`. Log: `brain/Reports/app-redesign-v14-log.md`.

## Shell
- Desktop >=1024: top bar (logo pill, centered pill nav with sliding navy active pill, search/bell/help buttons, user chip + dropdown), 64px left icon rail (theme toggle top, page icons, help + log out bottom).
- Tablet 640-1023: top bar + icon rail only (labels in tooltips).
- Phone <640: slim top bar (logo, title, bell, avatar), fixed bottom tabs Home / Duties / Scan (raised center, `button` blue) / Alerts / Me (admins: Admin instead of Duties), safe-area padding, `pb-24` content, sheets instead of dropdowns, >=44px targets, 16px inputs, sticky form actions.
- Member nav: Dashboard, Duties/Calendar, Scan, Notifications, Profile. Admins also Roster and Admin.

## Done when
- All pages above use the shell, both themes, 390/834/1440 screenshots saved.
- No hex outside `tokens.css`, no green, no gradients. QR labels print as before.
- Tests green; brain-keeper updated the index.

## Result
- Slices S1-S7 built on `feature/app-redesign-v14` (2026-12-08). Not merged; owner merges after the browser check.
- Final suite: 2313 tests (2311 pass, 2 skip). Pint clean, build OK.
- Progress log: [[app-redesign-v14-log]]. Auto choices: [[app-redesign-v14-auto-choices]].
- Open owner questions: Backlog "Needs owner: app redesign V14".
