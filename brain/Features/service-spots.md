# Service spots on the week board
Status: built, committed, owner merges (2026-12-11)
Phase: 7 (post-launch UX)
Goal: An admin sees which regular services have no spots and sets them on the week board, for one service or several at once. Today a service without spots still goes on the calendar with "Create this month's services", but nobody can be assigned to it. Setting default spots is only possible one service at a time in the admin panel.
Users: branch-admin (own branch), super-admin (any branch)
Demo: `docs/design/roster-spots/demo.html`

## Screens / routes
- `/roster`, empty week panel: every regular service gets "+ Add spots" (no spots) or "Edit spots" (has spots, roles listed). A line above says how many services still need spots.
- Sheet "Spots" (existing `x-sheet`, roster look): 1. − / + per duty role, "Missing a role?" (existing `roster.roles.store`). 2. "Same spots for others?": tick boxes for the other services without spots, Select all.
- After saving: back on the same week and branch, toast with Undo.
- `POST /roster/service-spots` → `roster.service-spots.store`
- `POST /roster/service-spots/undo` → `roster.service-spots.undo`
- Both: auth, verified, policy, `throttle:30,1`. Phone, tablet and PC, light and dark.

## Data changes
None. Uses `service_duty_slots`.

## Permissions
`ServicePolicy::update` for every service in the request. A service or role of another branch fails the whole request.

## Interface (module `App\Services\ServiceSpots`)
```php
final class ServiceSpots
{
    /**
     * Set the weekly spots of one service, and give the same spots to others that have none. All or nothing.
     *
     * @param  array<int, int>  $slots    duty role id => people (1-20); [] removes the service's spots
     * @param  list<int>        $alsoFor  other services of $branch that have no spots yet
     *
     * @throws AuthorizationException  when $admin may not update these services
     * @throws ValidationException     keyed by service_id, slots, also_for
     */
    public function save(User $admin, Branch $branch, int $serviceId, array $slots, array $alsoFor = []): SpotsChange;

    /**
     * Put back what save() replaced.
     *
     * @throws AuthorizationException
     * @throws ValidationException  when the spots were changed again since, or a role is gone
     */
    public function undo(User $admin, SpotsChange $change): void;
}
```
`SpotsChange` (readonly, `App\Support`): the services changed, their spots before and after. The session keeps the last one for Undo, never the form.
No new seam: nothing here varies, so no interface or adapter.

## Rules
- Spots belong to the service and apply every week. Events already on the calendar do not change.
- Only active duty roles of the branch. Spots for an inactive role are kept untouched.
- A ticked service that got spots in the meantime is never overwritten: the save fails with a plain message.
- `slots` empty is allowed only without `alsoFor`.
- Nothing is sent to members.

## Approaches considered
1. Sheet on the week board with "Same spots for others" (picked by owner): fixes it where the problem shows, one save for many services.
2. Bulk action on the admin panel's Services list: less to build, but away from the roster.
3. Automatic default spots for every service: no clicks, but guesses the team a service needs.

## Out of scope
- Adding spots to events already on the calendar (admin panel, Events, still does this).
- Showing the service list on a week that already has events.

## As built (2026-12-11)
- Branch `feature/service-spots`, uncommitted, owner check pending.
- Files: `App\Services\ServiceSpots`, `App\Support\SpotsChange`, `ServiceSpotsController`, `StoreServiceSpotsRequest`, `roster/partials/spots-sheet`.
- Shared with Add event: `roster/partials/role-steppers` and `resources/js/role-steppers.js`.
- Review: no must-fix items. A retry on simultaneous saves was added after review.
- Undo toast sits above the download selection bar.
- Browser check on a throwaway database at 360, 768, 834 and 1280px.
- Full test suite 2026-12-11: 2923 passed, 2 skipped, Pint clean.

Tasks: [[service-spots-tasks]]
Related: [[roster-export]], [[simple-roster]]
