# Link preview (share card)
Status: done
Phase: 7
Goal: a good-looking card when someone shares the site or the Join link on Messenger, Facebook or X. No black bars, right size, JPG (some apps do not show WebP).
Users: visitor, member
Screens / routes:
- `/join`: `public/images/og-join-team.jpg` (through `App\Support\JoinSharePreview`)
- Homepage and every other public page: `public/images/og-site.jpg` (both public layouts)
Data changes (tables, columns): none.
Permissions: none, public pages.
Out of scope: a different picture per church or page; changing the title and description under the picture.
Notes / decisions:
- 2026-12-28: owner picked option A, the real cover photo with the official logo, over the 3D console on navy (B) and on the light homepage color (C).
- Both pictures are 1200x630. The words are part of the picture, so a new tagline needs a new picture and new alt text.
- When a picture changes, give it a new file name. Facebook and Messenger keep the old one for the same address. Refresh with the Facebook Sharing Debugger.
- The old `og-join.jpg` is no longer used but stays on disk, for cards shared before.
