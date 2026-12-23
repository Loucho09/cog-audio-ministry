# Members' area premium look
Status: done (built 2026-12-23 on branch `claude/confident-ritchie-iqryvk`, not merged)
Phase: 7
Goal: every signed-in member page feels calm, clear and high quality. Same data, same features, same menu.
Users: member (admins see the shared pages Profile, Settings, Alerts and Scan gear in the same look)
Approved: owner, 2026-12-23. Target pictures: `docs/design/members-premium/` (Main, HomePhone, Schedule, Profile).
Screens / routes: `/dashboard`, `/my/*`, `/notifications`, `/profile`, `/settings`, `/training`, `/scan`, `/report-problem`, `/my-reports`, `/thanks/new`

## Rules
- One navy panel per page holds what matters most: the next duty (Home), the cover request (My schedule), who you are (Profile), progress (Training).
- White cards, 20px corners, soft shadow, no outline. Dark mode: panel color and a hairline. No cards inside cards; use rows.
- One main button per question: navy pill. Other buttons: outlined pill. No arrow circles.
- Same words for the same action: "Yes, I'll serve" and "I can't".
- Two columns on PC (main and side), one on phone and tablet. A card is never stretched to match its neighbour.
- Profile shows values first; each form opens with Edit. A wrong entry or a link such as `/profile#contact` opens its form.
- "You" stays green ([[serving-label-green]]). Raised Scan button stays in the phone bar.

Data changes: none. Permissions: none.
Out of scope: homepage, `/admin`, week board, menu, words in emails.
Tasks: [x] 1 shared look + Home, [x] 2 My schedule, [x] 3 Profile + Settings, [x] 4 Alerts, Training, Scan gear and small pages, [x] 5 checks (light, dark, 360 to 1440, tests).
Notes / decisions: replaces the card and order rules of [[accounts-platinum-look]] and [[member-home-layout]] on member pages. The training banner moves from the top of Home to the side column.
