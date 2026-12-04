# Admin menu: "News" kept on the tablet rail (2026-12-04)

Status: accepted
Context: the Filament sidebar and the admin home menus renamed "Announcements" as a plain label. The tablet rail item is 76px wide with 11px text.

Decision: the tablet rail keeps the short label "News". Everywhere else the menu says "Announcements".

Why: "Announcements" needs about 80px or more at 11px text. It would clip or wrap on the rail.

Scope: label only. Route and permissions unchanged.

Related: [[admin-panel-restyle]] (menu regroup, commit 245bf7e).
