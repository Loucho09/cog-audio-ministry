# Glossary (plain words for the app)
Status: approved by owner 2026-12-01 (return-condition labels shown to owner before Phase 5 build). Rule: [[simple-ux-principles]]. Feature: [[simple-ux]].

Use the "Say" column in every user-facing label (Blade, emails, notifications, Filament labels for daily screens). Keep the "Code" column as is: enum values, columns, routes, classes.
Labels will live in `lang/en/terms.php` (Phase 1), read with `__('terms.<key>')`.

## Things
| Code / old label | Say | Notes |
|---|---|---|
| duty assignment, assignment | **duty** | "Your duty on Sunday 9AM" |
| slot, open slot | **spot**, **empty spot** | "2 empty spots this week" |
| swap, offer swap | **cover**, **Ask someone to cover** | |
| open swaps | **Duties that need cover** | |
| claim | **I can cover** | button |
| event (generated from a service) | **service** | special one-off events stay "event" |
| generate events | **Create this month's services** | Filament action |
| unavailability, mark unavailable | **Days I can't serve**, **Add a day I can't serve** | |
| loan, borrow / return | **Borrow** / **Bring back** | "Borrowed by you" stays |
| due_at | **Bring back by** | |
| return_condition | **How is it?** | |
| QR labels | **Gear stickers** | |
| scanner, scan | **Scan gear** | |
| join application | **Request to join** | admin: "People who want to join" |
| training record | **Training** | |
| skill | **Skill** | |
| trainer | **Trained by** | one field |
| announcement | **Announcement** | |

## Statuses (word + pill tone)
Pill tones: **Needs you** (action), **Waiting**, **Done**, **Info**. See [[simple-ux-kit]].

| Enum value | Say | Tone |
|---|---|---|
| DutyStatus `assigned` | Please reply | Needs you |
| DutyStatus `accepted` | You're serving | Done |
| DutyStatus `declined` | Can't make it | Info |
| DutyStatus `swap_requested` (enum label matches since 2026-12-02) | Looking for cover | Waiting |
| DutyStatus `swapped` | Covered | Done |
| SwapStatus `open` | Looking for cover | Waiting |
| SwapStatus `claimed` | Waiting for admin OK | Waiting (admin view: Needs you) |
| SwapStatus `approved` | Covered | Done |
| SwapStatus `rejected` | Not approved | Info |
| SwapStatus `cancelled` | Cancelled | Info |
| EquipmentStatus `available` | Ready to borrow | Done |
| EquipmentStatus `borrowed` | Borrowed | Waiting |
| EquipmentStatus `maintenance` | Being fixed | Info |
| EquipmentStatus `retired` | Not in use | Info |
| ReturnCondition `ok` (now "OK") | Good | Done |
| ReturnCondition `missing_parts` (now "Missing parts") | Missing a part | Needs you (admin) |
| ReturnCondition `damaged` (now "Damaged") | Damaged | Needs you (admin) |
| TrainingLevel `learning` | Still learning | Info |
| TrainingLevel `assisted` | Can do with help | Waiting |
| TrainingLevel `solo` | Can do alone | Done |
| JoinApplication `pending` | Waiting for review | Waiting (admin view: Needs you) |
| JoinApplication `approved` | Welcomed | Done |
| JoinApplication `rejected` | Not this time | Info |
| Announcement `draft` | Draft | Info |
| Announcement `scheduled` | Scheduled | Waiting |
| Announcement `live` | Posted | Done |
| Announcement `expired` | Ended | Info |

## Open questions
- ~~"Small problem" mapped to `missing_parts`~~ Resolved 2026-12-01: owner said no, it changes the meaning. One button per existing `return_condition` value, labels say exactly what the value means: Good / Missing a part / Damaged. No database change.
- "service" vs "event" wording for one-off events.
