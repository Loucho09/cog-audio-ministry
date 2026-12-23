# Accounts redesign look (Platinum)
> Member pages: card, order and arrow rules replaced by [[members-premium-look-decision]] (2026-12-23).
Date: 2026-12-11
Status: built on `feature/accounts-platinum`, waiting for the owner's check and merge. Choices marked "without the owner" need the owner's OK.
Related: [[accounts-platinum]], [[accounts-platinum-tasks]], [[clean-platinum-theme]], [[admin-home-design-lock]], [[app-redesign-v14-mix]], [[tagalog-strings]]

## Decision
Signed-in pages (member and admin) use the Platinum look that the owner picked: `docs/design/accounts-platinum/FINAL.md` (the 18 picks).
This replaces [[admin-home-design-lock]] and the console look on account pages. The public pages keep their own rules.

## Choices made without the owner (owner to confirm)
- Big number on a list page = rows the list shows now (current tab, filters and search).
- Reports: the number = duties in the period.
- Alerts: the number = unread.
- Home (Overview): the number = duties that need an answer.
- Form pages: no number.
- Pinned announcement: a line card, not a blue banner.
- "Needs action": dark outline with icon and word, not orange (the Platinum palette has no orange).
- Gallery and Team: photo cards.
- Number boxes keep their hint text on phones.
- Duties have no page of their own. The menu opens the duties part of the home.
- Admins get the admin menu on profile, settings, alerts and scan.
- Save messages stay at the top of the page.
- Reports: the Download button is a menu with both CSVs.
- The scan camera sits in a card.
- Buttons "Yes, I'll serve" and "I can't" keep their words.

## Consequences
- Admin home (`/admin` and admin `/dashboard`) follows this note, not the image lock.
- Public `app.css` went from 171 kB to 140 kB. Account styles load on signed-in pages only (`account.css`).
