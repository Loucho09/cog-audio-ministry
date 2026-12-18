# Thank-you notes and the Thanks wall
Status: built (2026-12-18, branch `claude/thank-you-notes`, uncommitted; owner review pending)
Phase: 7 (post-launch)
Goal: members thank each other after serving; the branch sees the thanks on one wall.
Users: member, branch-admin (own branch), super-admin (any branch)

## Rules (agreed with the owner)
- A member thanks a member who served the same event with them (both duties accepted, real accounts, no guests), when that event started in the last 14 days and has already started.
- A branch-admin thanks any member of their branch; the super-admin any member of any branch. Nobody thanks themselves; admins and guests get no notes.
- Note: 1 to 280 characters, trimmed. Optional link to the shared service (a member's note always gets the shared event; an admin's only if the member served it).
- Up to 10 notes per sender a day (RateLimiter, rolling 24 hours), plus the route throttle (`throttle:30,1`).
- The recipient gets an Alert "X thanked you" (database channel only, never email; the phone push follows by itself through `QueuePhonePush`). It opens My branch at the wall.
- The recipient can hide a note (gone from the wall and the Home card). The sender can delete their own note any time. Admins hide and show again in `/admin`; nobody edits someone else's words.

## Screens / routes
- My schedule (`/my/duties`): "Say thanks" card: services served in the last 14 days with the teammates beside you, each with a Say thanks button. Hidden when nobody to thank.
- `GET /thanks/new?to=&event=` (`thanks.create`): the note form with a character counter. `POST /thanks` (`thanks.store`), `POST /thanks/{note}/hide` (`thanks.hide`), `DELETE /thanks/{note}` (`thanks.destroy`).
- My branch (`/my/branch`): "Thanks wall", the branch's notes newest first, 10 a page (`?thanks=2`).
- Member home: "Thanks you got", the newest 3 notes to you, only when you have some.
- `/admin` → Roster → Thank-you notes: branch-scoped list, filter hidden/branch, Hide / Show again (records `hidden_at`, `hidden_by`). Members list ⋮ menu → Say thanks (admin note).
- Admin guide: `thank-you-notes` in `App\Support\AdminTutorials` and `lang/en/admin_learn.php`.

## Data
`thank_you_notes` (new table, additive): branch_id (the recipient's branch), sender_id, recipient_id, event_id (null on event delete), body (280), hidden_at, hidden_by, timestamps; indexes (branch_id, created_at) and recipient_id. Users deleted → their notes go too.

## Code
- Module: `App\Services\ThankYouNotes` (canThank, sharedEvents, send, teammates, wall, received, hide, unhide).
- `App\Policies\ThankYouNotePolicy`; `create` and `delete` are personal in `Gate::before` (the super-admin goes through the policy, so they cannot thank themselves or delete someone else's note).
- `ThankYouNoteController`, `StoreThankYouNoteRequest`, `App\Notifications\ThankYouNoteReceived`, `App\Filament\Resources\ThankYouNotes`.
- Copy: `lang/en/thanks.php`; Tagalog draft in `lang/tl/thanks.php` (every line: TODO owner check).
- Tests: `tests/Feature/ThankYouNotesTest.php`.

## Out of scope
Email, reactions or replies, editing a note, a wall for visitors, seeder demo notes.
