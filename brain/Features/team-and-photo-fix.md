# Team section and photo storage fix
Status: built and reviewed 2026-12-11 on `fix/team-and-photos`, committed; owner merge and Laravel Cloud bucket pending
Phase: 7 (post-launch fix)
Goal: A person added under Team shows on the homepage by themselves, with a photo that stays after every deploy.
Users: visitor (sees the team), branch-admin, super-admin
Why: reported by a ministry tester: the person they added, and the photo, did not appear.

## Cause
- The live homepage has no Team section (checked 2026-12-11), so `MINISTRY_SHOW_TEAM` is off there. Nothing in the admin form says so.
- A person must also be Featured and Published. Only a super-admin can publish.
- Uploads go to the server's own disk. Laravel Cloud starts each deploy with a fresh disk, so uploaded photos are lost. Gallery uploads have the same problem.

Not checked: whether the tester's record is featured and published in the live database.

## Part A: the team section shows itself
- The section and its menu links show when at least one person is featured and published. Otherwise nothing shows.
- `MINISTRY_SHOW_TEAM` and the "TODO: team member" cards are removed. To hide the section, unfeature everyone. See [[team-section-shows-itself]].
- Publishing rule stays: a branch admin's person waits for the super-admin.
- The Team list and edit page say where each person stands: "On the homepage", "Waiting for super-admin", or "Not featured".

## Part B: photos stay
- Team photos, gallery photos and gallery thumbnails use one disk, chosen by `PHOTO_DISK` (default `public`, so local development does not change).
- On Laravel Cloud, `PHOTO_DISK` is the name of a public bucket. The package behind it is in [[package-flysystem-s3]].
- Thumbnails must read the original through the disk, not through a server file path (a bucket has none).
- The thumbnail list is cached and refreshed when a photo changes. Today every homepage visit lists the folder, which would be slow on a bucket.
- Photos already lost cannot be restored. They must be uploaded again.

## Screens / routes
No new routes. Homepage, public menu and footer, Admin > Team, Admin > Gallery.

## Data changes
None.

## Permissions
No change (`TeamMemberPolicy`, `GalleryImagePolicy`, `PublishGuard`).

## Interface
```php
namespace App\Support;

/** Who is in the homepage Team section. One query per request, shared by the page, menu and footer. */
final class HomepageTeam
{
    /** @return Collection<int, TeamMember> featured and published, full-time first */
    public function members(): Collection;

    public function isVisible(): bool;
}

/** The disk that holds team and gallery photos. */
final class PhotoDisk
{
    public static function name(): string;       // config('filesystems.photos')
    public static function get(): Filesystem;
}
```
No errors of their own. `GalleryThumbnail` keeps its public methods.

## Approaches considered
1. Show automatically, with a bucket for photos (recommended): matches what the owner told the tester, and fixes the cause.
2. Only turn on `MINISTRY_SHOW_TEAM`: no code, but visitors see TODO cards when nobody is featured, and photos are still lost.
3. Store photos in MySQL: no bucket, but a bigger database and slower pages.

## Tasks
1. Part A with tests: hidden when nobody qualifies, shown when someone does, menu links follow, branch admin's person stays hidden until published.
2. Part B with tests: uploads, deletes, URLs and thumbnails on a fake bucket disk that has no server paths.
3. Update `.env.example`, `DEPLOY.md`, `LAUNCH-DAY.md`, `CLAUDE.md` (flag removed), and the brain.
4. Full tests, Pint, `reviewer`, browser check on phone and PC, light and dark.

Branch: `fix/team-and-photos`, from the latest `origin/main`.

## Owner steps
1. Before the build of Part B: `composer require "league/flysystem-aws-s3-v3:3.*" --with-all-dependencies` (needed by Laravel Cloud buckets). The version has no caret: on Windows the `^` was dropped and locked 3.0.0.
2. Laravel Cloud: add a **public** bucket with the disk name `photos`. Do not make it the default disk. It is paid by usage, so set a budget alert (see `SPENDING-LIMITS.md`).
3. Set `PHOTO_DISK=photos`, then deploy.
4. Run `php artisan gallery:thumbnails`, upload the lost photos again, then redeploy once and check they are still there.

## As built (2026-12-11)
- `HomepageTeam` keeps its result on the request, so the page, menu and footer share one query per request.
- Uploads need only `->disk(PhotoDisk::name())`. Never add `->visibility('public')`: R2 refuses it.
- Admin status text comes from the `HomepageStatus` class (Filament).
- The thumbnail list is cached for 10 minutes and cleared when a photo changes.
- Photos over 8 MB get no thumbnail.
- A wrong `PHOTO_DISK` shows the page without the uploaded photos instead of an error.
- Checked in the browser on a throwaway database: homepage in dark mode at 1024px and in light mode at 375px, and the admin Team list.
- Not verified: a real bucket. Still to check on Laravel Cloud.

## Out of scope
Regular volunteers, the phone app and push notifications (each gets its own spec, see [[Backlog]]).

Related: [[homepage-sections]], [[gallery-upload-fix]], [[gallery-thumbnails-gd]]
