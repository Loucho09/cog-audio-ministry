# Simple UX Phase 6: Admin forms
Status: done (built, owner browser check pending) (2026-12-01, branch `feature/simple-ux-admin-forms`, auto-approved under autonomous run mode 2026-12-01)
Phase: 6 of [[simple-ux]]
Goal: the two admin forms that confused people read in plain words. Training uses Glossary level words and shows ONE trainer field. Announcements show a live preview and three clear choices: Post now, Schedule, Save draft.
Users: branch-admin, super-admin (Filament `/admin`). Members never reach these forms.
Rules: [[simple-ux-principles]] · Words: [[Glossary]] · Classes: [[tailwind-literal-class-names]]

## Screens / routes (Filament-native, no custom Livewire)
- `/admin/training-records` create and edit: level options "Still learning / Can do with help / Can do alone" (from `lang/en/terms.php`); a toggle "Trained by someone with an account" switches ONE visible field: a member picker, or a typed name. The two can never both be filled in the form.
- `/admin/announcements` create and edit: a live preview card (title, body, who sees it, when) and a radio "What do you want to do?" with Post now / Schedule / Save draft. The date picker shows only for Schedule.

## Interface changes
- `App\Enums\TrainingLevel::label()` reads `terms.training_level.*` (values unchanged). The member dashboard card therefore also shows the plain words.
- Training service rule unchanged: `TrainingRecordService` stays the single source of truth (account wins over name, one required). The form only hides the other field.
- Announcement: no new column. `publish_at` null = draft, future = scheduled, now or past = posted. New UI-only form field `when` (`now|later|draft`) is turned into `publish_at` by `AnnouncementResource::applyWhen()` before saving, then dropped.
- Notifications unchanged: Create/Edit pages dispatch `NotifyAnnouncementRecipients` only when status is live (and `notified_at` null); scheduled posts go through `announcements:publish-due`; drafts never notify.

## Data changes
None.

## Permissions
Unchanged: Policies and `visibleTo()` scoping. Tests: branch-admin cannot reach another branch, member cannot reach `/admin`.

## Out of scope
Custom Livewire pages, new packages, role or auth changes, editing `publish_at` of posts that are already posted (kept as is).

## Tasks
[[simple-ux-admin-forms-tasks]]

## Notes
- Choice is a radio (Post now / Schedule / Save draft) plus one Save button, not three buttons: Filament create/edit pages have one submit, and the radio keeps the preview in step with the choice. Recommended and auto-approved.
- Posting a draft already notified once never re-notifies (`notified_at` claim). Switching a live post to draft hides it; `notified_at` stays.
- Filament has no custom theme, so the preview uses Filament's own `x-filament::section` and `badge` (no brand-green/amber, no custom classes that the panel CSS would purge).
- Backlog: Skill and other Filament forms still use developer wording.
- A post members were already told about (`notified_at` set) is never announced again, even if switched to Schedule or Draft and then Post now. The Save draft helper text says so.
- Trainer: required by the service, so the one visible trainer field is required in the form.
