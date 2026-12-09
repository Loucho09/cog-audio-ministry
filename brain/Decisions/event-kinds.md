# Event kinds (regular, special, ministry)
Date: 2026-12-09
Status: decided (owner approved the demo `docs/design/simple-roster/demo.html`)
Related: [[simple-roster]], [[duty-roster]], [[duty-ux-simple]]

## Decision
- Add `events.kind` (regular, special, ministry; default regular) and `events.host_ministry` (nullable, 60 chars) on the existing `events` table.
- Special and ministry events are rows in `events`, not rows in `services`.
- Only regular events link to a weekly service. Special and ministry events refuse a service.
- The "Hosted by" list comes from `config('ministry.host_ministries')`, not the database. Placeholder names until the owner and Kyle confirm them.
- `host_ministry` is cleared on save unless the kind is ministry.

## Why
- Kyle could not tell where the "Spot" list came from. Only Stagetech showed, because it was the only duty role. He asked for "special services" and "Ministry Events" (other ministries' fellowships).
- `services` is the weekly schedule (day, time, date window). A special service or a fellowship is a one-off, so it does not fit there. Putting it in `services` would also show it in the public homepage schedule.
- A `kind` column is additive: existing rows become regular, no data loss, and the board and Filament can filter by it.
- Ministry host names change rarely and need no admin screen, so config is enough (CLAUDE.md: contacts and flags live in config).

## Consequences
- Regular length defaults to 120 min, because `Service` has no duration (same as `EventGenerator`).
- Generated events from `EventGenerator` stay regular. The generator is not changed.
- Ministry and special events need their name and time typed in; they have no service-based defaults.
- Public homepage does not list special or ministry events (out of scope).
