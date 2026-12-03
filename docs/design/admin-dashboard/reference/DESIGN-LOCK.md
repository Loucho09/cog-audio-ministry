# Admin home: DESIGN LOCK (owner approved 2026-12-04)

Build the admin home to match these 3 images exactly. They are the source of truth.
If code and image disagree, the image wins. Do not "improve", reorder, rename, or add sections.

- `phone-390.png`   = 390px wide phone (image is 2x)
- `tablet-834.png`  = 834px tablet (2x)
- `desktop-1440.png` = 1440px PC (2x)
- HTML versions: `../phone.dc.html`, `../tablet.dc.html`, `../desktop.dc.html` (read for exact spacing/classes).

Text in [brackets] is placeholder: fill with real data. Everything else is exact copy.

## Order of sections (all sizes)
1. Header: greeting + "N things need you today" (+ buttons on tablet/PC)
2. Pinned card (light blue)
3. 4 number boxes CH 01-04
4. To do list
5. Services this week
6. Recent activity

## Header
- PC: small line "Good morning, [Admin name] · Dec 1 - 7" (sans, muted). Big title "5 things need you today" (bold, ~40px). Right side: "Add event" (white, 1px border) + "New announcement" (primary filled).
- Tablet: "Good morning, [Admin name] · COG Dasma", title, then the 2 buttons on their own row under the title, left aligned.
- Phone: mono label "ADMIN · COG DASMA", "Hi, [Admin name]" bold, bell button (round, 1px border, red dot when unread) top right. Then title "5 things need you today" (~30px). No buttons in header (the + in the bottom bar replaces them).
- The number in the title = number of To do items. 0 items -> "You're all set today".

## Pinned card
- Background light blue (primary at ~6%), 1px border primary at ~25%, `rounded-console`.
- Mono label: PC "PINNED FOR ALL MEMBERS AND ADMINS OF COG DASMA", tablet/phone "PINNED FOR COG DASMA". Global pin: "PINNED FOR ALL BRANCHES".
- Title bold. Line: "Seen by X of Y" (+ " · pinned Dec 01" on PC).
- Buttons "Edit" + "Unpin": white with primary border + primary text. PC/tablet: right side of card. Phone: two equal buttons full width under the text.
- No pin -> hide card (super/branch admin sees a small "Pin an announcement" link instead).

## Number boxes (CH 01-04)
- White card, 1px border, mono label, big number, small line under.
- PC: 4 in a row. Labels "CH 01 — APPLICATIONS" / "CH 02 — EMPTY SPOTS" / "CH 03 — COVERS" / "CH 04 — GEAR OUT". Lines: "Waiting for review" (primary color) / "This week" / "Needs your OK" / "N overdue".
- Tablet: 4 in a row, short labels "APPS / EMPTY / COVERS / GEAR", lines "To review" / "This week" / "Needs OK" / "N overdue".
- Phone: 2 x 2 grid, same short labels as tablet.
- CH 02 number is dark red (#9A3412-ish, use `accent-text` or the existing warn token) when > 0. Other numbers are `text`.

## To do list
- One white card. Header row: "To do" bold left, mono "5 ITEMS" right, 1px line under.
- Each row: tag pill, title (bold), sub line (muted), one button.
- Tags: Application = light blue pill, blue text. Cover = light orange pill, dark orange text. Empty spots = light orange pill, dark orange text. Gear = light grey pill, dark text.
- Buttons: Review (outline primary), Approve (FILLED primary, the only filled one), Open board (outline primary; phone label "Fill"), Remind (outline grey, dark text).
- PC/tablet: tag pill on the left in a fixed column, text middle, button right, all on one line.
- Phone: tag pill on top, then title + sub on the left and button on the right.
- Copy: "[Applicant] wants to join" / "Applied 2 days ago". "[Member] can cover [Member] · Wed Salvation Night" / "[Duty role] · 7:00 PM". "3 duties have no one this week" / "Sat Empowered Night · Sun 11:30 AM". "[Gear item] not returned" / "Borrowed by [Member] · 5 days ago".
- Empty -> "Nothing needs you right now."

## Services this week
- Title "Services this week". PC: link "Week board" top right. Tablet/phone: link "Open week board" at the bottom.
- Each row: service name, 4 small bars (one per seat), mono count right.
- Bar colors: filled = primary blue, empty = light grey, cover pending = orange. Count: "4/4" blue, "2/4" / "3/4" dark red, cover = "COVER" (PC) / "CVR" (tablet, phone) dark red.
- PC shows up to 5 rows + "+ N more Sunday services". Tablet/phone show 4 rows.

## Recent activity
- Title "Recent activity". Each item: text + time.
- PC: time on the right in mono ("10 MIN", "1 HR", "TODAY").
- Tablet/phone: time under the text in mono ("10 MIN AGO", "1 HR AGO", "TODAY").

## Layout per size
- PC (>=1280): left sidebar ~300px white with "COG Audio Ministry" + mono "ADMIN · COG DASMA", menu: Overview (active, light blue bg, count badge), Week board, Members, Join applications (count), Announcements, Gear, Training, Reports; "View homepage as visitor" at the bottom. Main: header, pinned, 4 boxes, then 2 columns: To do (~60%) | Services + Recent activity stacked (~40%).
- Tablet (768-1279): left icon rail ~80px: "COG" on top, Overview (active), Board, Members, News, More. Main full width: header, pinned, 4 boxes, To do full width, then Services | Recent activity side by side.
- Phone (<768): one column, fixed bottom bar: Overview, Board, big round "+" (primary, raised), Members, More. Page has bottom padding so the bar never covers content.

## Style rules
- Background `background`, cards `surface`, 1px border slate-200, radius `rounded-console` (6px). No shadows, gradients, glow, emoji.
- Fonts: Schibsted Grotesk for text, JetBrains Mono for labels, counts, times.
- Dark mode: same layout on navy, light-blue card becomes primary at ~12% on navy.
- Tap targets 44px+ on phone.
