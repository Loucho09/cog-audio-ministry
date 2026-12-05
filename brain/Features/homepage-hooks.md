# Homepage hooks
Status: done, merged to main; owner check pending (360px and dark mode)
Phase: 1

Related: [[00-Index]], [[Roadmap]], [[homepage-sections]], [[churches-list-in-config]], [[owner-wording-our-churches]]

Goal: visitors should feel how important the audio ministry is, want to join, and come back for updates. Owner request 2026-11-24.

Users: visitor

Screens / routes:
- `/` only (`home`, served by `HomeController`).
- Section order: hero, impact strip, about, what we do, "One sound, many churches" (churches), meet the team (flag), upcoming services, gallery, join us, stay updated, contact, footer. ~~FAQ hidden from the page.~~ (obsolete: FAQ removed, see [[faq-removed]])

Changes (built):
1. Hide FAQ from the homepage: `<x-home.faq>` removed from the welcome view and the FAQ query removed from `HomeController`. `Faq` model, table, seeder, factory and component kept (may return later). (obsolete: FAQ removed 2026-11-25, see [[faq-removed]])
2. Impact strip right after the hero:
   - Churches served: 4 (COG Dasmariñas main + Trece, Silang, Jabez), counted from the `branches` table. See [[marilag-is-dasma-subdivision]].
   - Services per week: counted from the `services` table (active rows).
   - Years serving: shown only when `MINISTRY_YEARS_SERVING` is set. TODO owner number. No invented numbers.
3. "One sound, many churches" section after what we do: COG Dasmariñas (main) plus Trece, Silang, Jabez. (Marilag removed 2026-11-25: it is the subdivision where COG Dasmariñas is, not a branch. See [[marilag-is-dasma-subdivision]].) Church logo `public/images/cog-church-logo.png`. Short "behind the sound" story (sound and mixing so every sermon and song is heard clearly). Names only; addresses TODO. List from `config/ministry.php` (see [[churches-list-in-config]]).
4. "Stay updated" section before contact: Follow on Facebook (`ministry.facebook_url`). Messenger (`ministry.messenger_url`) shows only when set.

v1.1 (2026-11-24, branch `feature/homepage-hooks`):
- Churches section uses the church logo `public/images/cog-church-logo.png` as a full-bleed dark photo background, like the hero. White text allowed on the photo.
- Per-church Facebook link: `facebook_url` on each item in the `churches` list in `config/ministry.php`.
  - COG Dasmariñas: https://www.facebook.com/COGAudioDasma (owner said use this; it is the Audio Ministry page, see TODO)
  - Trece: https://www.facebook.com/COGTreceMartires
  - Silang: https://www.facebook.com/cogsilang
  - Jabez: https://www.facebook.com/churchofgodjabez
  - ~~Marilag: none yet (TODO)~~ OBSOLETE 2026-11-25: not a church, see [[marilag-is-dasma-subdivision]]
- `public/images/cog-church-logo-256.png` is no longer used. Kept; owner to decide whether to delete.

Wording:
- Visitor-facing copy says "our churches", never "satellite" (owner decision 2026-11-24, see [[owner-wording-our-churches]]). Earlier "satellite" wording in this spec is superseded.

Data changes:
- None. No migrations.
- Config: `churches` list in `config/ministry.php`.

Permissions:
- Public, read-only.

Requirements:
- Works in light and dark mode and at 360px.
- Copy warm, simple, Tagalog-friendly; owner-confirm copy marked as pending.

Remaining TODOs:
- Years serving number (`MINISTRY_YEARS_SERVING`)
- Messenger link (`ministry.messenger_url`)
- Audio Ministry logo `public/images/logo.png` (navbar)
- Church addresses
- Owner review of "behind the sound" copy
- Owner browser check at 360px and dark mode
- ~~Marilag Facebook link (`facebook_url` in `config/ministry.php`)~~ OBSOLETE 2026-11-25: Marilag is not a branch, see [[marilag-is-dasma-subdivision]]
- Dasma church Facebook page: does COG Dasmariñas have its own page? Currently uses the Audio Ministry page.
- Decide on `cog-church-logo-256.png` (unused)

Out of scope:
- Public updates or news feed (parked in [[Backlog]] for Phase 5).
- Testimonies (parked in [[Backlog]]).
- Sticky join CTA (parked in [[Backlog]]).
- "No experience needed" steps (parked in [[Backlog]]; owner declined for now).
- Deleting FAQ code.
- Church addresses and details (TODO).

Tasks: [[homepage-hooks-tasks]]
Notes / decisions: [[churches-list-in-config]], [[owner-wording-our-churches]], [[section-backdrops]], [[stage-palette]]
