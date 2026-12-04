# Admin restyle v2: report

Branch: `feature/admin-panel-restyle` (not committed by the builder; main session screenshots, then commits). Feature: [[admin-panel-restyle]]. Design lock: `docs/design/admin-dashboard/reference/DESIGN-LOCK.md`.

## S1: shared sidebar + shared page frame (all /admin pages), 2026-12-04

### What changed
- `app/Providers/Filament/AdminPanelProvider.php`: `->topbar(false)` (no top bar, like the design), `->sidebarWidth('13.75rem')` (220px, same as the admin home sidebar). Status colours: success/info = Sky (blue, good), warning = Orange (needs action), danger = Red (problem), gray = Slate. New render hooks: `SIDEBAR_LOGO_AFTER` (brand block), `SIDEBAR_FOOTER` ("View homepage as visitor"), `LAYOUT_START` (tablet rail + phone bottom bar + More sheet), `PAGE_HEADER_HEADING_BEFORE` (mono kicker). The scoped admin-home Tailwind CSS now loads on every panel page. `boot()`: `Table::configureUsing(->stackedOnMobile())` for every admin table. The top-bar "View site as visitor" hook is gone.
- `resources/views/filament/brand-where.blade.php`: now "COG Audio Ministry" (bold) + mono "ADMIN · BRANCH" ("ADMIN · ALL BRANCHES" for super-admin); links to the admin home. No logo square in the sidebar (login page keeps the logo).
- New `resources/views/filament/sidebar-footer.blade.php`: "View homepage as visitor" at the bottom of the sidebar.
- New `resources/views/filament/page-kicker.blade.php`: small grey mono "ADMIN · BRANCH" line above every page title.
- New `resources/views/filament/mobile-nav.blade.php`: tablet icon rail (COG, Overview, Board, Members, News, More) and phone bottom bar (Overview, Board, raised "+", Members, More). Both "More" buttons open one sheet listing the full Filament menu (same groups, order, badges and permissions as the PC sidebar), Appearance (Light / Dark / Same as my device), Settings, View homepage as visitor, Log out. Dialog with focus trap, Escape and backdrop close.
- `resources/css/filament/admin-skin.css`: section 2 (chrome: sidebar look, sidebar hidden below 1280px, brand block, footer), section 5 (nav: light-blue active box with primary text, slate hover, mono group titles, no item icons, count right-aligned, filled chip on the active item), section 6 (outline buttons, 44px header buttons), new section 8 (page frame: padding per size, kicker / breadcrumbs as the mono line, big bold title, forms without sections in one flat card), section 9 (soft status pills from tokens: blue / orange `warn` / grey / dark red `live`), section 10 (phone tables as stacked cards: no labels, bold title, muted sub lines, tag on top, actions at the bottom), section 11 (empty states). New helper class `.cog-mono` for count/date/time columns (later slices add it per column).
- `resources/css/filament/admin-home.css`: hides the new rail/bottom bar on the admin home (it has its own shell). `tailwind.admin-home.config.js`: scans `filament/mobile-nav.blade.php`.
- `lang/en/terms.php`: `admin_home.all_pages` ("All admin pages").
- Tests: `tests/Feature/Admin/AdminPanelSkinTest.php` (colour map updated: warning is now orange; new tests for chrome, More sheet per role, stacked tables), `tests/Feature/AuthDashboardRedirectTest.php` (top-bar "View site as visitor" label removed; "View homepage as visitor" stays).

### How it matches the design
- PC 1280+: white 220px sidebar, 1px right line, brand text + mono branch, plain text menu, active = light-blue box + primary text + count chip, hover light slate, "View homepage as visitor" at the bottom. No top bar. Content padding 32px, mono kicker + 30px bold title, actions right.
- Tablet 768-1279: 96px icon rail exactly like the admin home rail (same classes and icons), Filament sidebar hidden.
- Phone below 768: bottom bar exactly like the admin home bottom menu (raised "+" = New announcement), content padded so the bar never covers it; tables become stacked cards below 640px.
- Light and navy dark both use tokens only.

### Not matching yet (later slices)
- Some pages have two filled primary header buttons (e.g. Events: "Generate events" + "New event"); "exactly one filled primary" is a per-page change (S2-S6).
- Record actions in tables are Filament icon links (edit / delete icons, "..." menus), not one outline button per row; per-resource change.
- Date / count columns are not mono yet: add `->extraAttributes(['class' => 'cog-mono'])` per column.
- Phone stacked cards use 640px (Filament's `sm`), the rest of the layout uses 768px; between 640 and 767 tables are normal tables (scroll sideways).
- The admin home PC sidebar shows its 8 locked links; other pages show the full Filament menu (with Roster / Gear & Training / Setup groups).
- The PC user menu (avatar + name) sits under "View homepage as visitor" in the sidebar footer (the design shows only the link); it holds the theme switch and log out.
- Phone page header: the design's "Hi, name" + bell is only on the admin home; other pages show kicker + title.
- `resources/views/filament/preview-site-link.blade.php` is now unused (deleting files needs owner OK).

### Needs owner
- Status colour change: `warning` badges are now orange (needs action) instead of the "Waiting grey" from [[simple-ux-principles]]. Orange is not amber, but it changes that older decision; confirm, then brain-keeper records it.
- OK to delete the unused `filament/preview-site-link.blade.php`?
- PC sidebar user menu at the bottom: keep (theme + log out) or move into a "More" style menu?

## S2: Members and Join applications (list + view), 2026-12-04

### What changed
- `app/Filament/Resources/JoinApplications/JoinApplicationResource.php`: one outline "Review" button per row ("Open" once reviewed), Approve / Reject in the ⋮ menu ("More actions"). Branch column only for super-admin (branch admins only see their own branch). "Submitted" column and view-page dates are mono (`cog-mono`). Approve is now the primary colour (the one filled button on the view page). View-page cards lost their icons (flat card, bold title). Empty states: "No applications waiting" / "You're all caught up..." etc. with an outline "Open the join form" button (opens `/join` in a new tab).
- `app/Filament/Resources/JoinApplications/Pages/ViewJoinApplication.php`: header = outline red "Reject" + filled "Approve" (only filled primary).
- `app/Filament/Resources/Users/UserResource.php`: one outline "Open" button per row (edit page), temporary password / resend in the ⋮ menu. "Joined" column mono. Empty state "No members yet" + "Add a member" (super-admin) or "Review join applications" (branch admin). New `reviewApplicationsAction()`.
- `app/Filament/Resources/Users/Pages/ListUsers.php`: header has exactly one filled primary: "New member" for super-admin, "Review join applications" for branch admins (they cannot create members; members come from approved applications).
- `resources/css/filament/admin-skin.css`: section 10, phone stacked rows put the row button on the right of the title + sub line (under the tag), like the To do rows. New section 12: filter tabs left aligned, no visible scrollbar anywhere, wrap onto a second line below 1280px (fixes the S1 phone scrollbar on every tabbed page).
- Tests: `tests/Feature/Admin/JoinApplicationResourceTest.php` (row Review + menu actions, empty state with join form link, branch column per role), `tests/Feature/Admin/UserResourceTest.php` (header button per role, row Open + mono, cross-branch denial).

### Screenshots (`docs/design/admin-dashboard/reference/`)
`built-members-1440.png`, `built-members-834.png`, `built-members-390.png`, `built-join-applications-1440.png`, `built-join-applications-834.png`, `built-join-applications-390.png`, each also `-dark`.

### Not matching yet
- Members has no separate view page (rows open the edit form); the edit form restyle is S7.
- Rows the admin may not edit (own account, other branch admins) show no button; the design always shows one.
- Join list "Account" column header shows even when no row is flagged (it only fills when an email already has an account).
- Filament's "Filters" button shows a "0" count chip and the phone list shows Filament's "Sort by" row; both Filament defaults.
- Stacked phone rows reserve 8.5rem on the right for the button + ⋮; long names wrap earlier than in the design.
- Join applications list has no header button (no natural main action there; the row "Review" is the action).

### Needs owner
- Branch-admin Members header button "Review join applications" (filled primary) replaces "New member", which they can't use. Keep?
- Row button wording: Members "Open", Join applications "Review" (pending) / "Open" (reviewed). OK?

## S3: Announcements and Reports, 2026-12-04

### What changed
- `app/Filament/Resources/Announcements/AnnouncementResource.php`: one outline "Edit" button per row, Delete in the ⋮ menu ("More actions", keeps Filament's confirm). Status + "Pinned" now one tag cell (Posted / Pinned / Scheduled = blue, Draft = orange, Ended = grey). Publishes / Ends dates mono and muted; "Ends" only on PC (xl), Branch only for super-admin from tablet. Title wraps. Empty state "No announcements yet" + outline "New announcement". Filters is a labelled "Filters" button (like Members). Header keeps exactly one filled "New announcement". No view page exists (rows open the edit form, S7).
- `resources/views/filament/pages/reports.blade.php`: rebuilt with the scoped admin-home Tailwind (`.cog-admin-home`): period card with mono labels and mono dates, totals as `CH 01 — DUTIES` … `CH 05 — COVERED` boxes (same classes as the admin home boxes; short labels on tablet; "No reply" number orange when above 0), "By member" / "By duty type" cards with bold title + mono count ("5 MEMBERS") + one outline "Download CSV", mono table headers and numbers. Phone: one row per member/type with a mono summary line. Empty: "No duties in this period. Pick another period above." Error line has `role="alert"`; period line is `aria-live`.
- `tailwind.admin-home.config.js`: scans the reports view. `lang/en/terms.php`: new `reports.*` keys.
- Central fixes (`resources/css/filament/admin-skin.css` + `AdminPanelProvider::boot`), all list pages:
  - Filters "0" chip hidden: `Action::configureUsing` adds `cog-filters-off` to the `openFilters` button when no filter is on; section 13 hides its chip. A real count still shows.
  - Empty band above search on phone removed: the empty header-actions box is hidden (`.fi-ta-header-toolbar > .fi-ta-actions:not(:has(*))`), search + Filters align right.
  - Bug fix in section 10: the phone row's right padding (room for row button + ⋮) never applied (lower specificity than the row padding rule). Now it does, and long titles wrap instead of running under the button. Members / Join applications re-checked at 390.
- Tests: `tests/Feature/Announcements/AnnouncementResourceTest.php` (row Edit + Delete in menu + mono, empty state, Filters chip on/off), `tests/Feature/Admin/ReportsPageTest.php` (CH boxes, empty period message). Existing role / cross-branch tests unchanged and passing.

### Screenshots (`docs/design/admin-dashboard/reference/`)
`built-announcements-1440.png`, `-834`, `-390`, `built-reports-1440.png`, `-834`, `-390`, each also `-dark`; re-shot `built-members-390.png`, `built-members-390-dark.png`.

### Not matching yet
- Phone list still shows Filament's "Sort by" row (Filament default).
- Announcements rows have no "Seen by X of Y" (only on the admin home pinned card); adding it is a data change, not a restyle.
- Reports header has no filled primary button: its actions are the two per-card "Download CSV" (outline). Period selects are native selects (styled with tokens), not Filament's select look.
- Reports "More" is the active rail / bottom bar item on tablet and phone (Reports is not on the rail).

### Needs owner
- Draft announcements use the orange "needs action" pill (it isn't posted yet). Keep, or grey?
- Reports: OK without a filled header button (downloads stay in each card)?

## S4: Events, Duty roles, Covers & swaps, Week board, 2026-12-04

### What changed
- `app/Filament/Resources/Events/EventResource.php`: name medium + wraps; "Starts" mono and muted (`Sat, Dec 5 · 5:30 PM`, no year so it fits a phone row); "Spots filled" is now a mono pill (`3 / 4`): blue = all filled, orange = spots still empty, grey = no spots set. Branch only for super-admin from tablet. One outline row button ("Edit", or "Open" for started read-only events), Delete in the ⋮ menu (keeps its confirm text). Empty state "No events yet" + outline "Add event". Labelled "Filters" button.
- `app/Filament/Resources/Events/Pages/ListEvents.php`: header = outline "Generate events" (grey, no icon) + filled "New event" (the only filled button). The `?action=generate` link from the empty week board still works.
- `app/Filament/Resources/DutyRoles/DutyRoleResource.php` + `Pages/ListDutyRoles.php`: title "Duty roles" (was "Duty Roles"), filled "New duty role". Order + "Used on" (`32 events`) mono; Active tick icon replaced by a pill (Active = blue, Off = grey). One outline "Edit" per row. Empty state "No duty roles yet" + "Add a duty role".
- `app/Filament/Resources/DutySwaps/DutySwapResource.php` + `Pages/ListDutySwaps.php`: title "Covers & swaps" (was "Swaps"). Columns: Event (bold) with the duty role under it, "When" mono, "Cover" (`Offered by → Covered by`, "No one yet"), status pill (Claimed = orange needs your OK, Approved = blue, Open / Rejected / Cancelled = grey), "Offered to cover" mono (PC only). Row button = outline "Approve"; Reject in the ⋮ menu (both keep their confirm + rule checks). No filled buttons on this screen. Empty state "No covers or swaps waiting" + outline "Open week board".
- `resources/views/roster/board.blade.php` (Week board): kicker muted, title 30px bold. "N spots still empty" is an orange mono tag (was blue info pill). Covers card is a flat card with a 1px border (was red border) and an orange "Waiting for admin OK" tag; Approve is now an outline primary button so "Send to members" stays the one filled button. Every service card (PC/tablet) has the admin-home "Services this week" fill bar under the name: one segment per seat, blue = someone on it, orange = cover waiting for OK, grey = empty, plus a mono `3/4` count (blue when full, orange when short). Phone card header shows the same bar.
- Tests: `tests/Feature/Admin/EventResourceTest.php`, `DutyRoleResourceTest.php`, `DutySwapResourceTest.php` (row button + menu, mono, empty states), `WeekBoardPhoneTest.php` (fill bar + orange cover tag, cross-branch board denial; the old "covers box stays red" test now expects the flat card).

### Screenshots (`docs/design/admin-dashboard/reference/`)
`built-events-1440.png`, `-834`, `-390` (S1 shots overwritten), `built-duty-roles-*`, `built-covers-swaps-*`, `built-week-board-*`, each also `-dark`.

### Not matching yet
- Week board phone readout ("23 EMPTY" blue, "1 COVER" red), phone service chips (blue empty / red cover edge) and PC seat chips ("CAN'T MAKE IT" etc.) keep the older board colours (decision "red only for covers"); only the header tag and covers card moved to orange. Left as is because tests and an earlier owner decision cover them.
- Week board is still a card grid with seat chips (needed to assign people), not service rows; the fill bar gives the "Services this week" look per card.
- Duty roles phone rows show Filament's bulk-select checkbox top right (bulk delete is the only delete for roles); no ⋮ menu there because there is no second row action.
- Events date column drops the year (fits phone rows); past events from an earlier year read the same as this year.
- Phone lists still show Filament's "Sort by" row.
- Swap status words come from `SwapStatus::label()` ("Claimed"); a friendlier "Waiting for your OK" would change shared labels (member side too).

### Needs owner
- Week board colours: move the phone readout, service chips and seat chips to the design-lock orange for empty spots / covers too (changes the "red only for covers" decision), or keep them?
- Events "Starts" without the year: OK?

## S5: Gear, Training, Skills (lists), 2026-12-04

### What changed
- `app/Filament/Resources/Equipment/EquipmentItemResource.php` + `Pages/ListEquipment.php` (Gear): header = one filled "New gear". Name bold with the category under it (search also finds category and serial number; the hidden "Serial number" column and its column-toggle button are gone). Status pill: Ready to borrow = blue, Borrowed = orange, Overdue (open loan past its due date) = dark red, Being fixed = dark red, Not in use = grey. "Borrowed by" = borrower name + mono line `Since Nov 28 · due Dec 3`. Location only on PC (xl), Branch only for super-admin from tablet. One outline row button: "Mark returned" while out (same `markReturned` action, same service + rules), otherwise "Edit"; ⋮ menu = "Edit" (while out) + "QR label". Empty state "No gear yet" + outline "Add gear". Labelled "Filters" button, no stripes.
- `app/Filament/Resources/TrainingRecords/TrainingRecordResource.php` + `Pages/ListTrainingRecords.php`: title "Training" (was "Trainings"), filled "Add training". Member bold, skill muted, level pill (Can do alone = blue, Can do with help = orange, Still learning = grey), "Trained on" mono, trainer only on PC. One outline "Edit" per row (no ⋮: no other row action). Empty state "No training yet" + "Add training".
- `app/Filament/Resources/Skills/SkillResource.php` + `Pages/ListSkills.php`: name bold (+ short description), Order mono (tablet+), Records mono (`12 records` / `No records`), Active pill (blue) / Off (grey) instead of a tick. Super-admin: filled "New skill" + row "Edit". Branch admins (cannot edit skills): filled "Add training" + row "See training" (training list filtered to that skill). Empty state "No skills yet" with role-specific text.
- `resources/css/filament/admin-skin.css` (section 13, all lists): the bulk-actions box is hidden while Alpine hides its menu (no row ticked), so search + Filters no longer wrap under an empty band on phones. Comes back when a row is ticked.
- `lang/en/terms.php`: `gear.*` list keys, new `training_list.*`, `skills_list.*`.
- Tests: `tests/Feature/Admin/GearTrainingSkillsListTest.php` (row buttons per state, Overdue pill + mono line, empty states, skills header/row per role, cross-branch, member/visitor blocked). Existing equipment/training tests unchanged and passing.

### Screenshots (`docs/design/admin-dashboard/reference/`)
`built-gear-1440.png`, `-834`, `-390`, `built-training-*`, `built-skills-*`, each also `-dark`.

### Not matching yet
- Gear edit page "Loan history" table (relation manager) is not restyled (edit pages are S7).
- Overdue mono line is muted grey, not red (the pill carries the problem colour; a red description needs a colour class Filament's CSS may not ship).
- Phone lists still show the "Sort by" row and row checkboxes (bulk "Print QR labels" on gear).
- No view pages exist for gear / training / skills; rows open the edit form (S7).

### Needs owner
- Training level colours: "Still learning" grey (neutral) and "Can do with help" orange (in progress). OK, or should "Still learning" be orange too?
- "Being fixed" gear uses the dark red problem pill (same as Overdue). OK?
- Branch-admin Skills header shows "Add training" (they cannot add skills). Keep?

## S6: Branches, Services, Gallery, Team (lists), 2026-12-04

### What changed
- `app/Filament/Resources/Branches/BranchResource.php` + `Pages/ListBranches.php` (super-admin; a branch admin can open the URL and sees only their own branch, read only): header = one filled "New branch". Name bold with the slug under it, blue "Main" pill (no icon), address muted (tablet+), contact (mono) and email on PC only, "6 accounts" / "11 services" mono and muted (no grey icon pills). No stripes, no column icons. One outline "Edit" per row; Delete in the ⋮ menu with the same safety checks as the edit page (hidden on the main branch). Empty state "No branches yet" + outline "Add a branch".
- `app/Filament/Resources/Services/ServiceResource.php` + `Pages/ListServices.php`: filled "New service". "When" is a mono readout `Tue 7:00 PM` (new `shortScheduleLabel()`; the edit page keeps the long `Tuesday · 7:00 PM`). Status pill without icon, shown on phones too (tag on top): Active / Scheduled = blue, Inactive / Ended = grey (Ended was orange). Branch column only for super-admin (tablet+), "Runs" mono on PC. One outline "Edit", Delete in the ⋮ menu (same delete note as the edit page). Empty state "No services yet" + "Add a service".
- `app/Filament/Resources/GalleryImages/GalleryImageResource.php` + `Pages/ListGalleryImages.php`: title "Gallery" (was "Gallery Images"), filled "Add photo". Rows with a 48px thumbnail in a flat bordered tile (`cog-thumb`: 1px border, rounded-console, no shadow). Published = blue, Pending approval = orange (no icon), shown on phones. One outline row button: "Edit", or "View" (opens the full photo in a new tab) on shared "All churches" photos a branch admin cannot change; Delete in the ⋮ menu (only where allowed). Empty state "No photos yet" + "Add photo".
- `app/Filament/Resources/TeamMembers/TeamMemberResource.php` + `Pages/ListTeamMembers.php`: title "Team", filled "Add team member". Round face with the same 1px border, name bold + role title, "Shown as" pills (Featured = blue, Full-time = grey) instead of tick icons, publish pill. One outline "Edit"; shared people a branch admin cannot change get a greyed "Edit" with the tooltip "Shared with all churches. Only the Audio Head can change this."; Delete in the ⋮ menu. Empty state "No team members yet" + "Add team member".
- `app/Filament/Support/PublishStatus.php`: the list column has no icon (the view/edit summary entry keeps it, S7).
- `resources/css/filament/admin-skin.css`: new section 14: `.cog-thumb` tile; phone stacked rows with a picture put it on the left of title + sub line + tag (the cell after it is the bold title). All lists: phone rows with one row button and no ⋮ reserve 6.25rem on the right instead of 8.5rem (titles wrap later; also helps Training, Duty roles).
- `lang/en/terms.php`: `branches_list.*`, `services_list.*`, `gallery_list.*`, `team_list.*`.
- Tests: new `tests/Feature/Admin/SetupListsTest.php` (row buttons + ⋮ per role, main branch not deletable from the menu, delete blocker still holds, mono time, pills, thumbnails, empty states, branch admin read-only branches, cross-branch, member/visitor blocked). Existing branch / service / gallery / team tests unchanged and passing.

### Screenshots (`docs/design/admin-dashboard/reference/`)
`built-branches-1440.png`, `-834`, `-390` (as super-admin), `built-services-*`, `built-gallery-*`, `built-team-*` (as branch admin), each also `-dark`.

### Not matching yet
- Team list shot shows the empty state (the demo data has no team members).
- Filter tabs (All / Active / Inactive etc.) keep their small icons, like Join applications.
- Phone lists still show the "Sort by" row and row checkboxes (bulk delete).
- No view pages for these four; rows open the edit form (S7).
- Branch slug under the name is plain muted text (not mono).

### Needs owner
- Services "Ended" moved from orange to grey (nothing for the admin to do). OK?
- Shared gallery photos: branch admins get "View" (opens the photo); shared team members get a greyed "Edit" with a tooltip (no tooltip on phones). OK, or hide the button on those rows?
- `tests/Feature/Admin/TmpProbeTest.php` is an empty leftover from this slice (the builder could not delete files). Not committed; please delete it.

## S7: create / edit forms (all resources), 2026-12-04

### What changed
- `resources/css/filament/admin-skin.css`, new section 15 (every form, central): section cards keep the flat 1px card (section 3) with a bold 16px heading, muted description and no header icon; labels always on top (inline labels forced on top), ink colour, 600 weight; helper text small and muted; read-only fields sit on the page grey; prefix icons muted; dates and times (native and Filament pickers) in JetBrains Mono; repeater rows with the 1px border. Save / Cancel are 44px (48px on PC), Save is the one big filled button (wider padding, 10rem min on PC). Phone (<768): the button row is a sticky white band above the bottom bar, Save fills the row with Cancel beside it; on create pages (3 buttons) Save gets its own row and "Create & create another" + "Cancel" share the next. Outline danger buttons use the LIVE red tokens (outline, never filled). Table headings inside edit pages (Loan history, Assignments) bold 16px. Section 8: the "one flat card" rule now only skips forms with real schema sections, so the Announcement form (which has the preview card inside) is one flat card too.
- `app/Providers/Filament/AdminPanelProvider.php`: `DeleteAction::configureUsing(->outlined())`, so Delete in every edit header is an outline red button.
- All 13 resources: `$hasTitleCaseModelLabel = false`: titles and buttons in sentence case ("Edit gear item", "Create event", "Delete event"). Gallery, Team and Training set `$breadcrumb` to the menu name (was "Gallery images", "Team members", "Trainings").
- `Users/Pages/EditUser.php`: "Set temporary password" / "Resend" header buttons outline (Save changes is the one filled button).
- `Equipment/EquipmentItemResource.php`: the locked Status field shows "Borrowed" (was the raw value "borrowed"); still never offered as a choice, same `in` rule.
- `Equipment/RelationManagers/LoansRelationManager.php` (Loan history on the gear edit page): borrower bold, Borrowed / Due as muted mono dates (`Nov 30, 2026`, "No due date"), one status pill (Still out = orange, Overdue = dark red, "Returned Dec 3" = blue); Returned by / Note on PC only, Condition from tablet. One outline "Mark returned" row button (same action and service), "Set due date" in the ⋮ menu ("More actions"). Empty state "Never borrowed yet".
- `Events/RelationManagers/AssignmentsRelationManager.php` (event edit page): member bold, role muted, Responded mono (tablet+), "Assign" is an outline primary header button (no icon; Save is the page's filled button), "Remove" an outline red row button (keeps its confirm). Empty state "No one is on this event yet".
- Plain-English labels (no field / validation changes): Announcements "Body" -> "Message"; Duty roles "Name" -> "Duty role name" (+ "The spot people fill, like Sound or Lights."), "Sort order" -> "Order in lists"; Services "Role" -> "Duty role", "Quantity" -> "How many people?", "Add role" -> "Add a duty role", "Sort order" -> "Order on the schedule"; Gallery "Alt text" -> "Photo description", "Sort order" -> "Order in the gallery"; Team "Role / title" -> "Role or title", "Sort order" -> "Order in the team list" (all order fields: "Lower numbers show first."); Branches "Slug" -> "Web address name" (create hint "Filled in from the name. Small letters, numbers and dashes only."), "Facebook URL" -> "Facebook page link" ("Starts with https://").
- Tests: new `tests/Feature/Admin/AdminFormsSkinTest.php` (sentence-case title + outline Delete, member header buttons outline, Borrowed label on a locked gear form, loan history pills / row button / ⋮ action per state, cross-branch gear edit + loan history denied, member / visitor blocked).

### Screenshots (`docs/design/admin-dashboard/reference/`, full page)
`built-event-create-*`, `built-event-edit-*`, `built-announcement-create-*`, `built-member-edit-*`, `built-gear-edit-*`, `built-service-edit-*`, `built-gallery-create-*` (branch admin), `built-branch-edit-*` (super-admin); each `-1440`, `-834`, `-390`, also `-dark`. Spot-checked at 390 light (not saved): announcement edit, duty role create / edit, training create / edit, team create, gear create, service create, skill edit, branch create, member create.

### Not matching yet
- No form reference image exists in the design lock (it covers the admin home only); forms follow its card / button / type rules.
- Phone lists inside edit pages still show Filament's "Sort by" row (same as the list pages).
- Repeater rows (event spots, service duty roles) keep Filament's red trash icon and the reorder handle.
- Inputs with a prefix icon (Branches, Members, Services, Gallery, Team) keep the icon box; the design shows plain inputs.
- Edit page side summaries (Account, Summary) keep their small entry icons and the black avatar circle.
- Users "Role" select shows the raw role names (`member`, `branch-admin`, `super-admin`); left alone because roles are owner-only territory.
- Loan history dates dropped the time (fits the phone row next to "Mark returned").

## Summary (S1-S7), 2026-12-04

### All pages done
Shared chrome (PC sidebar, tablet rail, phone bottom bar + More sheet, page frame) on every /admin page; lists: Members, Join applications (+ review page), Announcements, Reports, Events, Duty roles, Covers & swaps, Week board, Gear, Training, Skills, Branches, Services, Gallery, Team; create / edit forms for all of them (incl. Gear loan history and Event assignments). Admin home was locked earlier (DESIGN-LOCK).

### Screenshots (`docs/design/admin-dashboard/reference/`)
- Admin home / chrome: `built-desktop-1440*`, `built-tablet-834*`, `built-phone-390*`, `built-dashboard-admin-*`, `built-dashboard-super-*`, `built-roster-admin-*`, `built-roster-super-*`, `built-sidebar-branch-admin-*`, `built-sidebar-super-admin-*`.
- People: `built-members-*`, `built-join-applications-*`, `built-member-edit-*`.
- News and reports: `built-announcements-*`, `built-announcement-create-*`, `built-reports-*`.
- Roster: `built-events-*`, `built-event-create-*`, `built-event-edit-*`, `built-duty-roles-*`, `built-covers-swaps-*`, `built-week-board-*`.
- Gear and training: `built-gear-*`, `built-gear-edit-*`, `built-training-*`, `built-skills-*`.
- Setup: `built-branches-*`, `built-branch-edit-*`, `built-services-*`, `built-service-edit-*`, `built-gallery-*`, `built-gallery-create-*`, `built-team-*`.
(`*` = `-1440`, `-834`, `-390`, each also `-dark` from S2 on.)

### Still not matching (all slices)
- Phone lists show Filament's "Sort by" row and bulk-select checkboxes; stacked cards start below 640px, not 768px.
- Filter tabs keep small icons; some rows have no button where the admin can't act (own account, other admins).
- Week board keeps the older chip colours (red only for covers) and its card grid; only header tag, covers card and fill bars changed.
- No view pages for most resources (rows open the edit form); Announcements have no "Seen by X of Y" in the list.
- Events / Loan history dates drop the year / time to fit phone rows.
- Swap status words come from shared labels ("Claimed").
- Forms: prefix-icon boxes, repeater trash icons, summary-card icons, raw role names in the Users role select.
- PC user menu (avatar + name) under "View homepage as visitor" in the sidebar; "Hi, name" + bell only on the admin home.

### Needs owner (combined)
1. Status colour: `warning` badges are orange (needs action) instead of "Waiting grey" from [[simple-ux-principles]]. Confirm.
2. Delete the unused `resources/views/filament/preview-site-link.blade.php`?
3. PC sidebar user menu at the bottom: keep, or move into a "More" style menu?
4. Branch-admin Members header "Review join applications" (filled) instead of "New member". Keep?
5. Row button wording: Members "Open", Join applications "Review" / "Open". OK?
6. Draft announcements orange (needs action) or grey?
7. Reports without a filled header button (downloads stay per card). OK?
8. Week board colours: move readout / chips to the design-lock orange (changes "red only for covers"), or keep?
9. Events "Starts" without the year. OK? (S7 also dropped the time from Loan history dates.)
10. Training levels: "Still learning" grey, "Can do with help" orange. OK?
11. "Being fixed" gear uses the dark red problem pill. OK?
12. Branch-admin Skills header shows "Add training". Keep?
13. Services "Ended" grey instead of orange. OK?
14. Shared gallery photos: "View" for branch admins; shared team members: greyed "Edit" + tooltip. OK, or hide?
15. Delete the empty leftover `tests/Feature/Admin/TmpProbeTest.php`.
16. (S7) Sticky Save band on phones above the bottom bar: keep, or plain button at the end of the form?
17. (S7) Users role select shows raw role names; friendlier labels touch the roles UI. Change?
18. (S7) Sentence-case titles ("Edit gear item", "Create event") and the renamed field labels listed in S7. OK?

## Review fixes (2026-12-04)
Owner-approved fixes from the reviewer, one commit on `feature/admin-panel-restyle`.
1. Gear list: the name's sub line shows the serial again, mono: "Microphone · SN DAS-0003". Below PC size (< 1024px) the serial drops to its own line (`.cog-serial` in `admin-skin.css`) so it never splits mid-number or runs under the "Mark returned" button on phones. `location` now shows from `lg` (1024px, tablet landscape) instead of `xl`. `md` was tried: the 834px table overflowed sideways (705px in a 686px box), so 834 keeps location hidden (search still finds it).
2. "Mark returned" now uses `->authorize()` with the same rule as `EquipmentLoanService::return` (the borrower, or whoever may manage the item: branch-admin of its branch, super-admin). Hidden instead of failing with a toast; the service check stays.
3. Phone stacked tables: column labels are visually hidden (sr-only pattern) instead of `display: none`, so screen readers still read them. Looks the same.
4. New tests: shared Gallery/Team rows hide Delete for branch-admins; own-branch gallery row Delete works; branch-admin cannot delete a branch (hidden + policy); main branch row Delete hidden; Mark returned hidden when not allowed; serial shows on the name line.
5. `AdminPanelProvider`: `->sidebarWidth()` and the "Brand skin" comment on separate lines.
Screenshots re-shot: `built-gear-{1440,834,390}(-dark).png`.
