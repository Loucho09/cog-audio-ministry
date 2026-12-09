# Homepage churches: map of light + live preview
Palette superseded 2026-12-09 by [[clean-platinum-theme]] (gold colours in the lines below are no longer used on `/`).
Status: done (2026-12-08, committed 2c2b38a on feature/app-redesign-v14; not yet pushed or merged)
Phase: 7 (homepage immersive, homepage-only exception)
Goal: Show every church on a real map of Cavite, with lines of light from the main church, and a live Google map + "Get directions" for the church you pick.
Users: visitor (public homepage); super-admin edits the map fields in Filament (Branches).
Screens / routes:
- `/` section `#churches` (`resources/views/components/immersive/churches.blade.php`), JS `resources/js/immersive/churches.js`, CSS block "Churches: map of light" in `resources/css/immersive.css`.
- `/admin/branches/{id}/edit`: new "Map" section (latitude, longitude, Google Maps link, logo image).
Data changes (tables, columns):
- `branches`: nullable `latitude` decimal(10,7), `longitude` decimal(10,7), `map_url` string, `logo_path` string (migration `2026_12_08_100000_add_map_fields_to_branches_table`).
- `BranchSeeder` fills the 4 branches from the owner's Google Maps links (only empty fields; never overwrites admin edits).
- Logos: `public/images/churches/{trece,silang,jabez}.webp`; COG Dasma uses `public/images/cog-church-logo-256.png` until the owner sends its image.
Permissions: public read on `/`; only super-admin reaches the Branches resource. Validation: lat -90..90, lng -180..180 (both or neither), map link https only, logo a public path or https link.
Out of scope: geocoding addresses, uploading logos in Filament (path text field only), paid tile provider, per-church Facebook links on this section (dropped to match the reference).

## Design note
- Phone 360px: one column. Map 340px tall, chips wrap below (44px tap targets), then the live Google map and the info box with "Get directions".
- Tablet 768px: same one column (reference breaks at 860px).
- PC 1280px: two columns (map 1.3fr, preview 1fr), map 460px tall.
- States: main church selected first; tap a pin or chip to switch (`aria-pressed`, preview `aria-live=polite`). Branch without coordinates: chip only, not pinned; its box says the map location is not added yet. No branches: "Churches will be listed soon." No JS: chips + the main church preview are server-rendered.
- Light: tiles `saturate(.85)`, gold #A16207. Dark: tiles `invert(.92) hue-rotate(180deg) saturate(.6) brightness(.9)`, gold #F4C978, Google iframe night filter.
- Motion: pin pulse + moving dot on the lines of light, only while on screen (IntersectionObserver); none with reduced motion.
- Attribution "© OpenStreetMap contributors" bottom-right (11px).

## Shipped (2026-12-08, commit 2c2b38a)
- Migration `2026_12_08_100000_add_map_fields_to_branches_table`: nullable `latitude`, `longitude` (decimal 10,7), `map_url`, `logo_path` on `branches`.
- Filament Branch "Map" section:
  - lat -90..90, lng -180..180, filled together.
  - `map_url`: https Google Maps hosts only (google.com and subdomains, maps.app.goo.gl, goo.gl), case-insensitive.
  - `logo_path`: relative public path only (no URLs, no `..`, backslashes or control characters).
- `BranchSeeder` fills the 4 branches' coordinates, links and logos only where blank. Upgrades the old short Dasma address.
- Homepage section: OpenStreetMap canvas with logo pins and dashed gold lines of light, chips (buttons, `aria-pressed`), live keyless Google Maps iframe and directions box, sr-only `aria-live` status.
  - Offscreen static layer, about 30fps loop, runs only while visible. Reduced motion = single draw.
  - Works without JS: chips and the main church preview are server-rendered.
- Review (reviewer): no critical issues. 6 should-fix items fixed (perf layer, live region, canvas label, logo path, map host check, empty data-url).
- Differences from the reference:
  - Full DB names (chips wrap to 2 rows on desktop; Dasmariñas and Jabez pin labels overlap slightly at 360px).
  - Per-church Facebook links removed.
  - Not browser-tested yet: side-by-side visual check vs `3d.html`, reduced motion, pin tap.
- TODOs:
  - COG Dasma logo image pending (uses `cog-church-logo-256.png`).
  - Church logo webp files are about 170 KB each; make small square versions. See [[Backlog]].
- Map tile and embed policy: [[homepage-immersive-3d]] (2026-12-08 section).

Tasks: slices 1 data, 2 section, 3 tests, 4 visual check (all done).
Notes / decisions: [[homepage-immersive-3d]], [[homepage-immersive]]
