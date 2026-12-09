# Member phone (contact number)
Status: done (built, reviewed, review fixes applied 2026-12-09; full suite 2470 tests: 2468 pass, 2 skip; Pint clean; awaiting owner browser check + commit). Branch `feature/member-phone`, based on `feature/recovery-email`.
Phase: 7 (post-launch addition)
Goal: every account can add an optional contact phone number so their branch admin can reach them about duties.
Users: member | branch-admin | super-admin (visitors never see it)
Screens / routes:
- `/settings`: new "Contact number" card (`CH 05 — CONTACT`, `#contact`) with its own form, between the settings form and the Security card.
- `PATCH /settings/phone` (`settings.phone.update`, auth, `throttle:30,1,phone`): `SettingsController@updatePhone` + `UpdatePhoneRequest` (errors in their own `phone` bag). Empty value clears the number.
- Filament users list: toggleable, copyable "Contact number" column (md+). Edit page: "Contact number" in the read-only Account side card (copyable).
Data changes (tables, columns):
- `users.phone` string(20) nullable (migration `2026_12_09_200000_add_phone_to_users_table`). In `$fillable` (not a recovery column).
Permissions:
- Only the account owner edits their number (route has no user id; it always updates the signed-in user).
- `/admin` is view only: `EditUser`/`CreateUser` save only `name`/`email` (+ branch/role for super-admin), so a crafted `data.phone` is ignored for every admin.
- Branch scoping unchanged: `UserResource::getEloquentQuery` (super-admin all, branch-admin own branch) + `UserPolicy`. Members cannot reach `/admin`.
Rules (owner decisions 2026-12-09, final):
- Contact only: no SMS, no new packages, never used for sign-in or recovery.
- Philippine mobile only. Accepts `09XXXXXXXXX`, `+639XXXXXXXXX`, `639XXXXXXXXX`, spaces and dashes allowed. Stored as `+639XXXXXXXXX`, shown as `0917 123 4567`. `+63 0917…` is rejected. Logic in `App\Support\PhilippinePhone` (`normalize`, `format`).
Out of scope: SMS/Messenger, phone verification, admins editing other people's numbers, landlines and foreign numbers, phone search/filter in `/admin`.
Tasks: one slice (migration, support class, request, route, controller method, settings card, Filament column + entry, tests).
Notes / decisions: [[recovery-email]], [[account-settings]], [[member-phone-contact-only]]

## Owner decisions (2026-12-09)
- Phone is contact only: no SMS, no new packages, no spending limits needed. See [[member-phone-contact-only]].
- Philippine mobile only, normalized to `+639XXXXXXXXX`, shown as `0917 123 4567`.
- Visible to the account owner, their branch admins and the super-admin. View-only in `/admin`.
- `phone` is in the `User` model `#[Hidden]` list (reviewer hardening), so it is not exposed in serialized output.
- Settings card copy says "branch admin and the ministry head can see it".
- Builds on [[recovery-email]]: the recovery feature is kept; the phone card sits beside it.

## Design note
- Phone 360px: one column inside an app card; current number (mono) then the field, Save full width. `type="tel"`, `inputmode="tel"`, `autocomplete="tel"`, hint with the format, `aria-describedby` + `aria-invalid`, status in an `aria-live` region.
- Tablet 768px and PC 1280px: two columns in the card (current number and intro left, form right), same as the Security card.
- States: empty ("Not added yet"), saved ("Contact number saved."), cleared ("Contact number removed."), invalid ("Please enter a Philippine mobile number, like 0917 123 4567."). Tokens only, light + dark. Text in `lang/en/settings.php` (`contact.*`).
- Flash uses its own session key `phone_status` so it never shows in the Security card (which shows any other `status`).

## Tests
`tests/Feature/MemberPhone/MemberPhoneTest.php`: page shows the field, accepted formats normalize, invalid rejected (incl. `+63 0917…`), clearing (empty and null), only the signed-in account changes, guest blocked, super-admin sees all (list + edit), branch-admin sees own branch, cannot list or open another branch user (404), member cannot reach `/admin`, crafted Filament edit cannot change a phone (branch-admin and super-admin).
