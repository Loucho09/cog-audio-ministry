# Homepage full improvement
Status: done, merged to local main via `homepage-hero-redesign` (not pushed; origin/main is 10 commits behind); owner check pending
Phase: 1 homepage follow-up (owner brief 2026-11-29, "HOMEPAGE — FULL IMPROVEMENT")
Goal: fix the hero and homepage bugs, add working homepage features (3-step join form, live/next service, schedule with .ics, interactive console, header nav), realistic CSS console in light and dark, site palette refresh.
Users: visitor (homepage, join form); branch-admin + super-admin (receive join notifications).
Screens / routes: `/` (all sections), `POST /join` (also used by the homepage sheet, JSON when requested), `/join` page, `GET /services/{service}/ics` (if not already present).
Data changes: `join_applications` adds nullable `role`, `experience`, `available_services` (json), `message`; `age` becomes nullable (no existing data changes).
Permissions: public form (CSRF, honeypot, throttle `join-form`); notifications to the chosen branch's branch-admins + super-admins (mail + in-app) and the ministry email.
Out of scope: 3D desk (stays off, see decisions), Announcements (Phase 5 v2), real content (vision/mission, team, stats, Messenger, address).
Tasks: [[homepage-full-improvement-tasks]]

## Decisions made while building (owner said "don't stop to ask")
- 3D desk stays OFF. The brief allows "keep the CSS console if it can't match"; the CSS console is the only hero visual. The 3D PBR items are not built.
- "Satellite" options come from the `branches` table (Dasma, Trece, Silang, Jabez). Marilag is Dasma's subdivision ([[marilag-is-dasma-subdivision]]), so the Dasma option reads "Dasma · Marilag" instead of a fifth branch.
- "Admin/Audio Head" = the branch's branch-admins (branch-head role was removed, [[remove-branch-head-decision]]) plus super-admins, plus an on-demand email to `ministry.email` (cogdasmaaudio@gmail.com).
- The brief brings back role, experience and availability fields that [[join-form-fields-trimmed]] removed; the owner's new brief overrides that decision.
- Livestream link = `ministry.livestream_url`, defaulting to the Facebook page.
- No lint/static-analysis tool exists in the project; checks use Pint (`--test`), `php -l` via tests, and `npm run build`. No package added.

## Tasks (slices)
1. Next-service/LIVE logic: server + client refresh in hero and schedule, unit tests.
2. Join backend: migration, request rules (3 steps), JSON response, notifications (mail + database + ministry email), tests.
3. Hero: content, layout (100svh at 1280×720/1440×900/1920×1080, phone/tablet stacks), chapter fixes (SCENE labels, no overlap, wordmark restore), border light, streak cleanup.
4. Console realism (brushed metal, LCD strips, knobs with LED arc, rubber keys, ridged caps, glowing meters) in light silver + dark anodized, theme transition; interactive channel cards.
5. Sections: marquee, About (stats/coming soon, paragraph moved), Join section (apply CTA, role chips, path stepper, 3-step sheet/inline form), schedule (LIVE/NEXT card, past/live/next marks, .ics), contact, header (active links, blur over dark, menu close, scroll-margin), palette E site-wide.
6. Verification: all widths × both themes, every button, form valid/invalid + DB row + notification, build/tests/pint, other pages, Lighthouse mobile, reviewer, brain.

## Outcome (2026-11-29)
Commits on `homepage-hero-redesign`: 59a3961, 3043d1b, dceeb3c, 5c4524f, 324ab75, f80c02a (not pushed). Test suite 1067 (1066 pass, 1 skip).
- Live/next: "LIVE NOW" window = service start to +90 min, refreshed client-side every minute; spans midnight. Schedule shows LIVE/NEXT card, DONE/LIVE/NEXT marks, `.ics` links (existing `services.calendar` route).
- `ministry.livestream_url` config (defaults to the Facebook page).
- 3-step join form: bottom sheet below 1024px, inline card at 1024px and up. `/join` shares the same partial. New nullable `join_applications` columns: `role`, `experience`, `available_services` (json), `message`; `age` now nullable.
- Services scoped to the chosen branch.
- Notifications: mail + database to the branch's branch-admins and super-admins; one separate mail to `ministry.email` (own try/catch). Bell rows for join applications link to the Filament view.
- Path-to-serve stepper replaces the SIGNAL READY card.
- Role chips and console channel cards ("LEARN THIS ROLE") preselect the role via `join:open` event or `?role=`.
- Header: scroll-spy, translucent blur, exact anchor landing (Lenis re-target).
- Hero: SCENE 01 to 04 labels, one scene visible at a time, wordmark restored, soft radial streaks, copy max 470/560px, buttons fit 100svh at all tested sizes.
- Console: realistic CSS console in light silver and dark anodized. 3D desk stays off ([[homepage-full-improvement-decisions]]). Phone shows 6 tappable channels (PASTOR, WL 1, WL 2, CHOIR, PLAYBK, STREAM).
- Palette tokens: section, live, live-tint, live-dot. Light page #EEF2F7.
- `MinifyHtml` middleware on the `/` route only. Theme colour tween runs only during toggle (`html.theme-transition`).

Verification:
- Widths 360 to 1920, light and dark: no overflow, no JS errors, no overlap.
- All links and buttons work. Form valid and invalid, DB row and notifications checked (QA rows deleted).
- Other pages OK. Member gets 403 on `/admin`.
- Lighthouse mobile, `artisan serve` (no gzip): median 73 (73/52/74). Gzip static snapshot (production-like): 85/85/88, accessibility 100, CLS 0.
- Owner decides whether 73 on the dev server blocks the push. See [[Backlog]].
