# Email design: Console
Status: built on branch feature/email-console (2026-12-11), design checked by owner and committed; not merged yet
Phase: 7 (post-launch UX)
Goal: Every email from the site looks like it comes from COG Audio Ministry, and the important part (what, when, where) is readable at a glance. Today they use Laravel's default look.
Users: member | branch-admin | super-admin
Demo: `docs/design/emails/choices.html`, choice 3

## What changes
- Dark band on top: white COG Audio logo, channel label, meter ticks.
- Order in the card: greeting, big title, message, fact rows (Duty, Event, When, Where, Status), button, small notes.
- Footer: ministry name, Dasmariñas, plain link in case the button fails. No "Regards" block.
- Works on PC and phone. Dark colours where the mail app supports them.
- English and Tagalog.

## Channels
| Label | Emails |
|---|---|
| CH 01 — Duty | assigned, reminder, removed, accepted, declined, cover requests |
| CH 02 — Announcement | announcements, private messages |
| CH 03 — Account | welcome, set or reset password, recovery email |
| CH 04 — Applications | new join application |
| CH 05 — Gear | gear return reminder |

## Interface
```php
// App\Notifications\Messages\ConsoleMail: a MailMessage that knows the console look.
final class ConsoleMail extends MailMessage
{
    public static function on(MailChannel $channel): self;   // enum: Duty, Announcement, Account, Applications, Gear
    public function title(string $text): self;               // big heading, plain text
    public function fact(string $label, ?string $value): self; // one row; a null or empty value is skipped
}
```
- `title()` and `fact()` take plain text and escape it themselves, so a caller cannot forget.
- `subject()`, `greeting()`, `line()` and `action()` work as before.
- Seam: each notification's `toMail()`. Who gets an email, when, and through which queue does not change.

## Bug fixed with it
An announcement line starting with `-`, `+` or `1.` becomes a list ("- Loucho" showed as a bullet). It must show as typed.

## Data changes
None. No new packages.

## Permissions
None changed.

## Approaches
1. Restyle Laravel's theme only: smallest, but no title, channel label or fact rows, so it would not match the demo.
2. **Picked: one mail class plus one shared template.** All 14 emails use it, so the look lives in one place.
3. A separate template per email: most freedom, but 14 files to keep the same.

## Out of scope
Wording of the emails, new kinds of email, email settings, Messenger or SMS.

## Slices
1. `ConsoleMail`, template, logo PNG, tests. Move the announcement email and fix the bullet bug.
2. Duty emails (6) and the gear reminder.
3. Account emails (5) and the join application.
4. Check PC, phone, dark, both languages; full test suite; `reviewer`.

## Owner steps after deploy
- Laravel Cloud: check `APP_NAME` is `COG Audio Ministry`, redeploy so the queue worker restarts.
- Send one real email and open it in Gmail on a phone. Needed because mail apps differ from a browser.

Notes / decisions: related [[recovery-email]], [[homepage-console-brand]]
