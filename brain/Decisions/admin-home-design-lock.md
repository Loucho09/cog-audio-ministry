# Admin home design lock
Date: 2026-12-04
Status: accepted. Open owner questions listed below.
Superseded for layout only (2026-12-07) by [[app-redesign-v14-mix]]. The content rules here (To-do items, pinned card, 3 activity items) stay.
Superseded on account pages by [[accounts-platinum-look]] (2026-12-11). The image lock and the console look no longer apply to signed-in pages.
Related: [[admin-panel-restyle]], [[admin-dashboard-mix]], [[admins-land-on-admin]], [[admin-home-blade]]

## Decision
Admin home design locked to docs/design/admin-dashboard/reference (owner, 2026-12-04).

- Source of truth: `phone-390.png`, `tablet-834.png`, `desktop-1440.png` + `DESIGN-LOCK.md`. Image wins over code.
- Built screenshots for comparison: `built-*.png` in the same folder (light, `-dark`, `-super`).
- Exceptions to the CLAUDE.md brand rules, allowed on this page only:
  - orange `warn` tokens (tags, CH 02 number, cover bars);
  - page background `section` #F8FAFC;
  - LIVE red for the phone bell unread dot.
- To do shows only Application, Cover, Empty spots, Gear. Declined-duties and drafts rows are filtered out.
- One pinned card: branch pin first, else the all-branches pin.
- Recent activity: 3 items (phone: 2).

## Open owner questions
1. Filled-button blue: #0369A1 (built) vs #0284C7 (image). #0369A1 is used for contrast AA.
2. Empty-spots window: "next 2 weeks" (image) vs "this week" (built).
3. Filament widgets are removed from `/admin`. Where should the super-admin see them?
4. No Settings / Log out on the PC sidebar.
5. Super-admin branch picker row is extra vs the images. Kept, because it is needed to switch branches.
6. `resources/views/filament/preview-site-card.blade.php` is unused. Remove later (never delete; mark obsolete).

## Why
The owner signed off the image set as the reference, so the built page must match it. Code is checked against the images, not the other way round.

## Consequences
- Changes to the admin home follow the images first; a difference needs owner approval.
- The brand exceptions above apply to the admin home only. Public pages keep the CLAUDE.md rules.
