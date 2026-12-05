# Simple UX for non-tech users (umbrella)
Status: done, merged to local main (not pushed) (2026-12-01, all phases 0-7 built); owner checks of phases 1-7 pending
Phase: cross-cutting follow-up to Phases 2-6, runs before Phase 6 reports (owner 2026-12-01)
Goal: members and admins open the app and know what to do in seconds. Plain words, one main button per card, status with colour + icon + word, daily tasks on simple Blade pages.
Users: member, branch-admin, super-admin, visitor (join form only)
Rules: [[simple-ux-principles]] · Words: [[Glossary]]

## Phases (each proposed and approved separately, own `feature/` branches)
| # | Name | Spec | Status |
|---|---|---|---|
| 0 | Merge unmerged work first | this note, Step 0 | done 2026-12-01 (merged to local `main`, not pushed) |
| 1 | Shared kit (status pill, action card, step tracker, `lang/en/terms.php`, `/dev/kit`) | [[simple-ux-kit]] | built 2026-12-01 (`feature/simple-ux-kit`, not merged; owner check pending) |
| 2 | Member home "What do I need to do?" (`MemberTodo` interface) | [[simple-ux-member-home]] | built 2026-12-01 (`feature/simple-ux-member-home`, not merged; owner check pending) |
| 3 | Admin home to-do inbox (branch-scoped counts) | [[simple-ux-admin-inbox]] | built 2026-12-01 (`feature/simple-ux-admin-inbox`, not merged; owner check pending) |
| 4 | Duty flows: week board, two-button duty card, cover tracker | [[duty-ux-simple]] | built 2026-12-01 (`feature/duty-ux-simple`, not merged; owner check pending) |
| 5 | Equipment: 3 condition buttons, reason when unavailable, scanner help | [[simple-ux-equipment]] | built 2026-12-01 (`feature/simple-ux-equipment`, not merged; owner check pending) |
| 6 | Admin forms: training levels wording, one trainer field, announcement preview + Post now / Schedule / Save draft | [[simple-ux-admin-forms]] | built 2026-12-01 (`feature/simple-ux-admin-forms`, not merged; owner check pending) |
| 7 | Join and first login wording, duplicate-email message, forced password reason | [[simple-ux-join-login]] | built 2026-12-01 (`feature/simple-ux-join-login`, not merged; owner check pending) |

## Step 0: branch state (checked 2026-12-01)
- Only `feature/training-records` is unmerged (8 commits ahead of `main`, 0 behind, so it merges fast-forward).
- Already merged into `main` and pushed (`origin/main` = `main`): `feature/equipment-qr-loans`, `feature/equipment-scanner`, `auth-dashboard-redirect`, `homepage-hero-redesign`. Their owner checks (browser, phone scanner over HTTPS) are still open but do not block code. The CLAUDE.md "Current phase" line and some Roadmap lines still say "not merged" and need fixing.
- Before merging `feature/training-records`: commit the brain updates on the branch; owner decides about the untracked `docs/COG-Audio-Feature-Guide.pdf`; owner browser check of Filament "Training" and the "My training" card; full suite passed 2026-12-01 (1327 pass, 1 skipped).
- Done 2026-12-01: `feature/training-records` merged to local `main` (b696aa7). Push was denied by permission settings, so `main` is not pushed to `origin`.

## Notes found while planning
- No `lang/` folder yet. Views use `__('English text')` (about 210 calls).
- No status colour tokens (success/warning). `x-duty-status-pill` is the only pill; colours are improvised from primary, accent and text opacity. Owner chose brand-only tones (no green/amber), see [[simple-ux-principles]].
- `x-tabler-icon` has 16 inline icons, used on the homepage only. It needs circle-check, alert-circle, info-circle (clock exists).
- Return condition today: enum `App\Enums\ReturnCondition` values `ok` / `damaged` / `missing_parts`, labels "OK" / "Damaged" / "Missing parts", shown as radios in `resources/views/equipment/_return-form.blade.php` and a select in Filament `EquipmentItemResource` (Return for them). Phase 5 relabels to Good / Missing a part / Damaged.
- Announcements have no "unread" state. Phase 2 must decide how "unread" works (likely the existing database notifications' `read_at`; check first).
- The member dashboard uses `rounded-2xl` (Backlog item); Phase 2 aligns it to `rounded-console`.

## Out of scope (whole feature)
- Tagalog translation files (the `lang/` setup makes them possible later).
- Database or enum changes, unless a phase spec asks and the owner approves.
- Homepage restyle.
