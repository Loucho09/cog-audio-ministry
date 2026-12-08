# Homepage immersive 3D design (homepage-only brand exception)
Date: 2026-12-08. Owner approved.
Palette superseded 2026-12-09 by [[clean-platinum-theme]] (the cream/gold palette below is no longer used; layout and the rest of this note still apply).
Related: [[homepage-immersive]], [[homepage-console-brand]], [[hero-join-brand-exception]], [[console-hero-color-exception]]

## Decision
The public homepage (`/`) is rebuilt from the owner-approved static design `docs/design/homepage-immersive/3d.html`:
a fixed full-screen three.js particle scene behind the page that morphs into one shape per chapter as you scroll.

## Why
The owner reviewed the 3D preview and chose it as the new homepage. It tells the ministry's story (the desk serves the
cross, faith comes from hearing, His praise be heard) better than the console hero.

## What the exception allows (homepage only)
- Palette: light mode warm cream `#F4F1EA` with deep gold `#A16207`; dark mode near-black `#04060C` with gold light `#F4C978`.
  These live as `--im-*` CSS variables in `resources/css/immersive.css`, not in the Tailwind theme.
- A cross of light in the 3D scene, a light beam behind it, additive particle glow, frosted panels (backdrop blur).
- Scripture on the page: Psalm 150:6 (hero), John 1:1, Romans 10:17, Psalm 66:8 (from `config/ministry.php`).
- The Church of God logo drawn by particles sampled from `public/images/cog-church-logo-256.png`.
- Rounded pill buttons and 16px panel radius instead of `rounded-console`.

## What stays the same
- Every other page (login, join page, dashboards, admin) keeps the console brand rules in CLAUDE.md.
  - Update 2026-12-09: superseded for `/login` only. The login page now follows this immersive look. See [[login-immersive-exception]] and [[login-immersive]]. Other auth pages keep the console rules.
- The join application form (modal) keeps its existing app styling and backend.
- No invented church facts: names, addresses and contacts come from the database and `config/ministry.php`.
- Reduced motion and no-WebGL visitors get a complete, readable page.

## Decisions 2026-12-08 (reference sync, uncommitted, awaiting owner check)
- (a) Owner decision: the "Join the team" button (`.imm-jbtn`) stays animated even with `prefers-reduced-motion`. CSS overrides the global reduced-motion rule in `resources/css/app.css` for this button only.
- (b) The homepage theme switch is a View Transitions reveal from the cross (or from the toggle when scrolled). No flash, no cascade, no colour fade. Crossfade (0.4s) is the fallback for reduced motion and browsers without View Transitions. See [[homepage-immersive]].
- (c) Roomy 50% glass cards with a text guard replace the 115vh chapters. Sections fit their content; cards are capped at 1120px.

## 2026-12-08: churches map tiles and embeds
See [[homepage-churches-map]].
- Map tiles come from `tile.openstreetmap.org` (free). Attribution "© OpenStreetMap contributors" is required and shown on the map. Follow the OSM tile usage policy; heavy traffic would need a paid tile provider.
- Live preview uses keyless Google Maps embed iframes (`maps.google.com/maps?q=LAT,LNG&output=embed`). No API key.
- The app has no CSP yet. If one is added, allow `img-src tile.openstreetmap.org` and `frame-src maps.google.com www.google.com`.
