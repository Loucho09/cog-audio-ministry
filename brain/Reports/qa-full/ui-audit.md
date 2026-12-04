# QA full check, step 4: UI/UX consistency audit (member + admin as one product)
Date: 2026-12-04 · Branch: `qa/full-check` · Auditor: feature-lead
Sources of truth (in order): `CLAUDE.md` brand rules, `brain/Decisions/`, `design-system/cog-audio-ministry/MASTER.md`, Simple UX kit (`resources/views/components`) + admin skin (`resources/css/filament/admin-skin.css`), `docs/design/`. Words: [[Glossary]] + `lang/`.

How it was checked:
- Static greps over `resources/views` (app screens only, not the homepage/hero): hardcoded hex, `rounded-*` other than `rounded-console`/`rounded-full`, `bg/text-black|white`, gray/amber/green palette classes, old glossary words in `__()` strings and Filament labels.
- Browser probe (QA DB `cog_audio_test_qa`, 1440px, light + dark) of every page below: every visible box with a border or fill whose radius is not 6px / pill, and any pure white or black fill in dark mode. Script: scratchpad `probe4.py` (throwaway, not committed).
- Label dump of every `/admin` page (headings, header buttons, columns, tabs, row buttons, form labels, sections, empty states) against the Glossary.
- Screenshots at 360px and 1440px, light and dark: `brain/Reports/qa-full/screenshots/` (this run) and `docs/qa-full/screens/4-*` (earlier step 4 slices).

Legend: OK = matches. FIXED `<hash>` = fixed in step 4. GAP = left, see note. LOCKED = differs from Glossary but kept on purpose (a decision or design lock says so; listed as a clash).

## Member screens
| Screen | Components | Tokens / radius / dark navy | Wording | Layout pattern | Usability |
|---|---|---|---|---|---|
| `/dashboard` member home (todo, week, pinned, announcements, gear, sidebar) | OK (x-status-pill, x-duty-card, action-card, skeleton) | OK; meter ticks use `rounded-[1px]` (dB tick shape, intended) | FIXED a11b63c gear button "Return" -> "Bring back" (+ aria "Bring back :name") | OK (phone bottom nav + More, PC sidebar, pinned card on top) | OK; "Remove this date?" uses the browser `confirm()` (see backlog) |
| Availability card (Days I can't serve) | OK | OK | FIXED 274340d glossary heading/button | OK | FIXED 274340d date errors under the field |
| Duty card / duty row (accept, I can't, ask for cover) | OK (shared `x-duty-card`, `x-cover-form`, `x-cover-tracker`) | FIXED 8c1836e buttons flat rounded-console | OK ("I can't", "I can cover", "Looking for cover") | OK | OK; decline asks to confirm |
| `/notifications` | OK (`x-notification-item`) | FIXED 4d91b53 rows/cards rounded-console, no shadow | OK | OK (page header, mark all read) | OK |
| Bell dropdown + live pop-up | OK | FIXED c506907 bell panel radius | OK | OK | OK (Escape fix in step 3C) |
| `/settings` | OK | FIXED 9dd0537 switch knob was pure white in dark mode | OK | OK (CH 01-04 cards, sticky Save on phone) | OK (labels, hints, aria-describedby) |
| `/profile` (name/email, password, email switch, delete account) | OK | FIXED 4d91b53 flat cards; FIXED 9dd0537 knob white + shadow in dark | FIXED 73d7c48 plain words; FIXED 4d91b53 role label | OK | OK; delete uses the shared modal with password |
| Member menu, dropdown, skip link | OK | FIXED cb85689 rounded-console | OK | OK | OK (focus ring on skip link) |
| `/login`, forgot / reset / change / confirm password | OK (`x-password-input`) | FIXED c506907 + cb85689 radius; remember-me checkbox `rounded` (4px native control, same as Filament checkboxes) | OK | OK (split photo panel on PC) | OK |
| `/scan` scanner, type a code | OK | OK | OK ("Scan gear") | OK | OK (camera / no camera errors) |
| `/e/{item}` gear page (borrow, bring back) | OK (`_return-form`) | OK | FIXED 62a3a0c admin heading "Return for them" -> "Bring back for them" | OK | OK; FIXED 1e245a4 broken sticker link goes back with a message |
| `/admin/equipment/labels` sticker sheet | print page, own CSS (print black on white is intended) | n/a (print) | FIXED a11b63c title "Gear stickers", hint "Scan to borrow or bring back" | OK | OK |

## Admin screens (Blade, inside the admin shell)
| Screen | Components | Tokens / radius / dark navy | Wording | Layout pattern | Usability |
|---|---|---|---|---|---|
| `/dashboard` admin home (todo, replies, services, pinned, more sheet) | OK | OK; fill-bar ticks `rounded-[1px]` intended | OK | OK (rail / bottom bar / More sheet) | OK |
| `/roster` week board | OK | OK | OK ("Create this month's services", spots) | OK (phone service chips, PC grid) | OK (undo toast 8s, pause on hover) |
| Admin skip link | OK | FIXED 9dd0537 `rounded-md` -> `rounded-console` | OK | OK | OK |

## Admin screens (Filament `/admin`)
Skin check: cards, modals, dropdowns, toasts, pagination, tabs, repeaters, inputs and buttons all draw 6px radius and theme tokens in both themes (probe found no other radius and no pure white/black fill, except the switch knob, now fixed). Table checkboxes are 4px (native control, same as the member login checkbox).

| Screen | Components | Tokens / radius / dark navy | Wording | Layout pattern | Usability |
|---|---|---|---|---|---|
| `/admin` Overview | OK (same partials as /dashboard) | OK | OK | OK | OK |
| Join applications list + review | OK (one outline "Review" row button) | OK | LOCKED nav/title "Join applications" (Glossary: "People who want to join") | OK (tabs Pending/Approved/Rejected/All) | OK (approve/reject confirm) |
| Members (users) list/create/edit | OK | OK | OK ("Open", "Review join applications") | OK | OK; FIXED f1bbd12 phone tap targets |
| Events list/create/edit + who serves | OK | OK | FIXED a672bc0 "Generate events" -> "Create this month's services" (same as week board), "Assignment removed" -> "Duty removed"; LOCKED nav "Events" / column "Event" (Glossary prefers "service") | OK | OK (remove asks to confirm) |
| Duty roles | OK | OK | OK | OK | OK |
| Covers & swaps | OK (status pills) | OK | LOCKED nav "Covers & swaps", column "Offered to cover" | OK | OK |
| Announcements list/create (live preview) | OK | OK; preview uses Filament gray tokens | OK | OK | OK |
| Gear list/create/edit + loan history | OK | OK | FIXED 62a3a0c "Mark returned" -> "Mark brought back", "QR label" -> "Gear sticker", "Print QR labels" -> "Print gear stickers" | OK | OK |
| Skills, Training list/create | OK | OK | OK ("How well can they do it?", "Trained by") | OK | OK |
| Reports | OK | OK | OK (plurals fixed in step 3D) | OK | OK |
| Gallery, Team | OK (`cog-thumb`) | OK | OK | OK | OK |
| Services list/create/edit | OK | FIXED 9dd0537 "Active" switch knob was white in dark mode | FIXED a672bc0 "Default duty slots" -> "Default spots" | OK | OK |
| Branches (super-admin) | OK | OK | OK | OK | OK |
| Page frame, breadcrumbs, list titles | OK | OK | FIXED f1bbd12 list titles capitalised | OK (kicker line, back link) | FIXED 1f055f7 (3D) breadcrumb 44px; FIXED f1bbd12 inputs 42px, checkbox 24px, toggle hit area |

## Clashes kept (decision wins over the Glossary / design rule)
- Filament nav labels "Join applications", "Covers & swaps", "Events", "Roster" are the admin restyle design lock ([[admin-panel-restyle]]), while the Glossary says "People who want to join", "cover", "service". Kept.
- Site preview banner uses soft amber ([[auth-dashboard-redirect]] allows it); [[simple-ux-principles]] says no amber "in the app". The banner is on the public site, so kept.
- Hero console and Join us colours: brand exceptions, not touched.

## Gaps left (to Backlog, not code)
- Native browser `confirm()` for "Remove this date?" and "I can't" vs the shared modal used for "Delete account": one confirm style would be nicer (needs a small new confirm sheet).
- `partials/dashboard-borrowed.blade.php` is not included anywhere (old member home). Wording updated anyway; delete needs owner OK.
- Filament announcement preview uses Filament `text-gray-*` classes (render fine in both themes).
