# Regular volunteers
Status: built and reviewed 2026-12-11 on `feature/regular-volunteers` (on top of `fix/team-and-photos`, merge that first); owner check pending
Phase: 7 (post-launch feature; extends the duty roster)
Goal: An admin marks a member once as regular for a weekly service and duty. New services then fill themselves with the regulars, and each one gets a message with their dates.
Users: branch-admin (own branch), super-admin (any branch), member (receives the duties)
Why: a ministry tester asked for it: set someone as a regular volunteer, their duties come in by themselves, then just notify them. Today every spot is filled by hand or with "Copy last week".

## Decided by the owner
- Same duty every week. No turns or rotation.
- Admins set it on the member's page.

## Screens / routes
No new pages.

**Admin > Members > a member**, new section "Regular duties" (plain members with a branch only):
```
Regular duties
Serves here every week. New services fill themselves.
  Service [Sunday 7:30 PM Service v]   Duty [Sound v]        remove
  Service [Wednesday 7:00 PM ... v]    Duty [Livestream v]   remove
  + Add regular duty
  [x] Tell them now about services already on the calendar
```
- The service list shows day, time and name. The duty list shows only duties that service has spots for.
- A service without spots cannot be picked. The hint says to add spots first on the week board.

**Admin > Events > "Create this month's services"**: new tick box "Tell the regulars their dates now", on by default. The result says how many events were made, how many spots were filled, and who was skipped and why.

**Week board > Add event (regular service)**: the regulars are filled in. Nobody is told until "Send to members", like today.

**Member**: one message for a batch, "You have 4 duties", with each date, time and duty. It links to the dashboard. Regulars need not answer each date; they only use "I can't" for a date that does not work (see Change below).

## Rules
- A regular gets a normal duty. Since 2026-12-11 it arrives Accepted, not "Please reply" (see Change below). Reminders, "I can't" and cover requests work as today.
- Filled once, when the service is put on the calendar. If an admin takes a regular off a date, nothing puts them back.
- When a regular duty is added, that member also gets the open spots of that service already on the calendar. Full spots are left alone.
- Skipped, never forced: marked away, spot full, duty no longer on that service, no longer a plain member of the branch.
- "I can't" is for that date only. Next week they are filled again.
- Removing a regular duty changes new services only. Duties already given stay.
- A duty cannot have more regulars than the service has spots. If the spots are lowered later, those set first go first.
- Special and ministry events are never filled.
- Moving a member to another branch, or making them an admin, removes their regular duties.
- Undo on "Add event" still works while the only people on it are regulars who were not told and have not answered.

## Messages
- One message per member per batch, in the bell always and by email if they have duty emails on. It uses the Console email design.
- A duty that was told is marked as told, so "Send to members" never repeats it.
- A duty removed before the message goes out is left off the list. If none are left, nothing is sent.

## Data changes
New table `regular_duties`. No change to existing tables or data.
- `id`, `user_id` (cascade), `service_id` (cascade), `duty_role_id` (restrict), `assigned_by` (nullable, null on delete), timestamps
- Unique: `user_id` + `service_id` + `duty_role_id`
- No `branch_id` of its own: the branch is the service's branch, so the two can never disagree.

Needs `php artisan migrate` on deploy.

## Permissions
- Set: `UserPolicy::update` for the member, and the service must be in the member's branch. A branch-admin cannot set it for another branch, another admin or themselves.
- Members cannot set or change their own regular duties.

## Interface
```php
namespace App\Services;

final class RegularVolunteers
{
    /**
     * Replace a member's regular duties. New ones also take open spots already on the calendar.
     *
     * @param  list<array{service_id: int, duty_role_id: int}>  $duties
     *
     * @throws AuthorizationException  when $admin may not manage this member
     * @throws ValidationException     keyed by duties.N.service_id, duties.N.duty_role_id
     */
    public function set(User $admin, User $member, array $duties, bool $tell = true): FillResult;

    /** @param Collection<int, Event> $events  events just created; only regular services are filled */
    public function fill(User $admin, Collection $events, bool $tell): FillResult;
}
```
- `FillResult` (readonly, `App\Support`): spots filled, people told, and who was skipped with the reason.
- Every duty is made through `DutyRosterService::assign()`, so its locks and rules stay in one place.
- `EventGenerator::generate()` returns the events it created instead of a number.
- `RosterEvents::create()` calls `fill()` for a regular service. `RosterEvents::delete()` gets the Undo rule above.
- No adapter: nothing here varies.

## Approaches considered
1. Set on the member's page (picked by owner): matches how the tester described it, one person at a time.
2. Set on the service, under each duty: shows the whole team, but the Spots sheet only appears on weeks without events.
3. Only "Copy last week": nothing to build, but it also copies one-time changes and must be pressed every week.

## As built (2026-12-11)
- Module `App\Services\RegularVolunteers` (`set`, `fill`). Result: `App\Support\FillResult`.
- Model `RegularDuty` (table `regular_duties`).
- Member edit page: section `RegularDutiesSection`.
- Notification `DutiesAssigned`, one per member per batch. The bell shows the first 3 dates; the alerts page and the email show all. A single new duty uses `DutyAssigned` instead.
- Branch change removes the member's regular duties (User updated hook). Role change to admin removes them too (`AssignRole`).
- Duties save in their own transaction, before the rest of the member page saves.
- Undo on "Add event" knows the filled people from a 1-day cached list of duty ids. If the cache is cleared, Undo is refused (safe side).
- If sending fails, the duties go back to "not told", so "Send to members" still works.
- Cost: about 9 queries per filled spot. 1 month (132 spots): 1.2 s locally. 3 months: 5.3 s. Not measured on production MySQL.
- Deploy: `php artisan migrate`.
- Checked in the browser: member page on phone, tablet and PC, light and dark; month form. Saving gave all 4 upcoming Sundays in one message.

## Tasks
1. Table, model and `RegularVolunteers` with rule tests first: branch scope, limits, skips, filled once.
2. Fill when services are created: month button, Add event, Undo.
3. The one-message-per-batch notification and the tick boxes.
4. Member page section: phone, tablet and PC, light and dark.
5. Demo seed data, full tests, Pint, `reviewer`, browser check, brain.

Branch: `feature/regular-volunteers`, on top of `fix/team-and-photos` (not merged yet when the build started; merge that one first).

## Out of scope
- Taking turns or rotation.
- Creating the month's services automatically (still one button a month).
- Seeing or setting regulars from the service or the week board.
- Phone push and loud alarms (own spec, with the phone app).

Related: [[duty-roster]], [[service-spots]], [[duty-availability]], [[duty-notifications]], [[simple-roster]], [[team-and-photo-fix]]

## Change: regulars are accepted automatically (owner approved 2026-12-11)
Status: built and reviewed 2026-12-11 on `feature/regulars-auto-accept` (on top of `feature/phone-push`)
Why: a regular who has to tap Yes for every date gets no reminders and shows as "no reply" in the report until they do.

- A duty given by the regular fill arrives as Accepted. Upcoming duties on the same service and duty that still wait for their answer are accepted too.
- Marker, no new column: accepted automatically = status Accepted, a member (not a guest) and `responded_at` empty. Every real answer sets `responded_at`.
- The member gets one message with the dates ("You're serving on these dates"), not a request to accept. Admins get no "accepted" message for these.
- "I can't" shows on these duties until the service starts: ask someone to cover, or just decline. Declining tells the admins like today and the fill never gives that date back.
- A duty the member accepted by tapping Yes still cannot be declined, only covered. Duties assigned by hand still ask.
- "Send to members", the one message per person and Undo on "Add event" also count these duties as not told / not answered.

### As built (2026-12-11)
- `DutyAssignment`: `isAutoAccepted()`, `isUnanswered()`, `arrivedAccepted()`; scopes `autoAccepted` and `unanswered`.
- `DutyRosterService::assign(accepted: true)` and `acceptForRegular`.
- Shared Blade component `duty-cant` for the "I can't" panel.
- Week board says "Accepted" and "Regular, accepted automatically."
- Report box hint: "Said yes, or a regular".
- A date already told with "please reply" is told again in the one message.
- A reminder also reaches a regular who was not told with "Send" yet.
- Regulars set before this version keep their waiting duties until an admin removes and adds the regular duty again. Nothing is live yet, so probably nobody.
