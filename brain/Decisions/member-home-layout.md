# Member home layout per device
> Card, order and arrow rules for member pages replaced by [[members-premium-look-decision]] (2026-12-23).
Date: 2026-12-03
Status: accepted
Related: [[member-dashboard-b]], [[simple-ux-member-home]], [[dashboards]]

## Context
Member dashboard B must work on phone, tablet and PC with the same content.

## Decision
- Phone (`md:hidden` bottom menu): raised round Scan gear in the middle.
- Tablet: left icon rail.
- PC: left sidebar with words.
- The same partials are rearranged with CSS grid.
- Existing covers, availability and training sections stay below, with anchors `#covers`, `#availability`, `#training`.
- Opt-in `wide` layout prop (content about 1120px beside the sidebar), only on this page.
- `bell` prop so the dashboard header shows the bell.
- The dark Scan gear button gets a border in dark mode.
- POST forms reuse the shared submit guard.

## Why
One set of partials keeps the three layouts in sync. Anchors keep the older sections reachable from the menu.

## Consequences
- Partials live in `resources/views/partials/member-b/`.
- The `wide` prop is not used on other pages.

Date: 2026-12-03
Link: [[member-dashboard-b]]
