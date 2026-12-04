# Duty response alerts: owner decisions and build choices
Date: 2026-12-04
Status: built on `feature/duty-response-alerts` (uncommitted). Items marked NEEDS OWNER CONFIRMATION were chosen during the build and must be confirmed.
Related: [[duty-response-alerts]], [[duty-response-alerts-tasks]], [[duty-notifications]], [[announcements]], [[admin-dashboard-mix]]

## 1. Private message deletes with the recipient (cascadeOnDelete) - NEEDS OWNER CONFIRMATION
- `announcements.recipient_id` is a nullable FK with `cascadeOnDelete`.
- Why: the approved plan said `nullOnDelete`. That would turn a deleted member's private message into a branch-wide message, so other members would see it.

## 2. New public method `AdminTodo::replies()` - NEEDS OWNER CONFIRMATION
- The approved interface said "no new public method". The reply list is a separate method so the locked To do list does not change.

## 3. "Reply to chase" definition - NEEDS OWNER CONFIRMATION
- "No answer yet": assignment still `assigned` and the member was notified (`notified_at` set).
- "Can't": assignment `declined`.
- Only duties in the next 14 days are listed.
- No automatic timer (owner chose this earlier).

## 4. Private messages always email - NEEDS OWNER CONFIRMATION
- A private message is emailed unless the member turned off announcement emails.
- When a member is picked in the form, the "email" and "homepage" toggles are hidden, because the rule above applies.

## 5. "Got it" unpins for good - NEEDS OWNER CONFIRMATION
- The member taps "Got it": the private pin is removed and the notification is marked read.
- Opening the message from the bell does not unpin it.

## 6. "Send message" prefill - NEEDS OWNER CONFIRMATION
- Opens the Filament announcement create form with the member selected.
- Pin is on by default.
- Title: "About your duty: <role>, <date time>".

## 7. Recipient locked after sending - NEEDS OWNER CONFIRMATION
- Once `notified_at` is set, the "Only for this member" select cannot change. The saved recipient stays on edit.
- Reason: the member was already told; changing the recipient would confuse them.

## 8. Policy checks use the post's branch only - NEEDS OWNER CONFIRMATION
- `view`, `update`, `delete` and `pin` check only the post's own branch (plus super-admin).
- Reason: a message stays manageable by its branch admins if the member moves to another branch.
- Sending a new private message still requires the recipient to be in the admin's branch (403 otherwise).

## Also built (no decision needed)
- Exact sent time and bold duty time on notifications (`App\Support\NoticeTime`).
- `DutyAccepted` sent to own-branch admins and super-admins on accept. Same settings rule as `DutyDeclined`.
- Private pin is separate from the branch/all-branches pin. It never replaces it.
- The More sheet on the admin home now uses Filament navigation.

## Not done
- Browser check on phone, tablet, PC, light and dark: owner to check.
- Out of scope (see [[Backlog]]): phone numbers on accounts; automatic no-answer timer.
