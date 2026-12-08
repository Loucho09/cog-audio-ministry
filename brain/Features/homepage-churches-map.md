# Homepage churches: map of light + live preview
Status: in progress (built 2026-12-08, uncommitted, awaiting owner check)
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

Tasks: slices 1 data, 2 section, 3 tests, 4 visual check.
Notes / decisions: [[homepage-immersive-3d]], [[homepage-immersive]]
