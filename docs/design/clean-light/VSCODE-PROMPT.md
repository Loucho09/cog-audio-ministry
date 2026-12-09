Change the homepage (`/`) and the login page (`/login`) from the cream/gold immersive palette to the "Clean Minimalist Light" palette with the **H Platinum** background. I approved this.

Visual target (open these first; the switcher at the bottom-left defaults to H Platinum):
- `docs/design/clean-light/home.html`
- `docs/design/clean-light/login.html`
- `docs/design/clean-light/bg-switch.js`: the H Platinum values

Rules:
- First create the branch `feature/clean-platinum-theme` from the current HEAD.
- The working tree has uncommitted recovery-email work (`app/Models/User.php`, `database/factories/UserFactory.php`, `app/Models/SecurityEvent.php`, the migration, `tests/Feature/RecoveryEmail/`, `brain/Features/recovery-email.md`). Do not touch, revert, stage or commit those files.
- Do not commit, switch away from the branch, or merge. Leave the changes uncommitted so I can review them.
- No new packages. Colours only: no layout, copy or motion changes.
- Build with the `feature-lead` subagent, then run `reviewer`, then `brain-keeper`.

Palette:
- Light mode:
  - page background `#E4E8ED`
  - panels and cards `#F3F5F8` (frosted panels use this colour at the same alpha as today)
  - text `#0F172A`, body text `#334155`, muted text `#64748B`
  - text fields stay white `#FFFFFF`
- The accent replaces gold everywhere:
  - `#0284C7` for large text (the "Audio" wordmark, big headings, accents), borders, focus rings and the 3D scene
  - `#0369A1` for small text and links, because `#0284C7` fails AA for small text
  - `#0EA5E9` as the second blue (the scene's blue particles, highlights)
- Dark mode: navy `#0B1120` background, text `#E2E8F0`, accent `#38BDF8`, second blue `#7DD3FC`, panels `rgba(11,17,32,…)` at the same alphas as today.
- The primary button stays ink `#0F172A` with white text in light mode, and `#E2E8F0` with `#0B1120` text in dark mode.
- LIVE red (`#B91C1C` light, `#FECACA` dark) stays. Never use green or gold/amber.

Where gold lives today (check with `grep -rniE "F4F1EA|F4C978|A16207|D4A440|8A6620|C8901E|E5BE6A|FFD36B|04060C|gold" resources/`):
- `resources/css/immersive.css`: the theme tokens and the Join button vars (`--jc1`, `--jc2`, `--jtip`, `--jfill`, ...). Map them to the blues the same way `docs/design/clean-light/home.html` does.
- `resources/js/immersive/scene.js`: clear/fog colour (light `0xE4E8ED`, dark `0x0B1120`), particle shader colours, beam/eq colours, star colour, church map canvas colours. Copy the vec3 values from `docs/design/clean-light/home.html`.
- `resources/js/immersive/login-dust.js`: dust and cross colours (light `2,132,199`, dark `56,189,248`).
- Gold classes or colours in `resources/views/welcome.blade.php`, `resources/views/components/immersive/church.blade.php`, `resources/views/layouts/guest-immersive.blade.php` and `resources/views/layouts/guest.blade.php`.
- The poster or fallback image for the 3D hero, if it is cream/gold: tell me rather than regenerating it.

Docs:
- Update the brand bullet "Homepage immersive 3D exception" in `CLAUDE.md`: cream/gold becomes Clean Minimalist Light with Platinum `#E4E8ED`, blue accent, navy dark mode.
- Add `brain/Decisions/clean-platinum-theme.md` (owner picked H Platinum on 2026-12-09, from these preview options: Original, A Soft slate, B Mist, C Cloud grey, D Porcelain, E Pearl, F Ice, G Stone, H Platinum, I Silver).
- Mark the cream/gold note as superseded. Do not delete notes.

Done when:
- `php artisan test` passes, `./vendor/bin/pint` is clean, `npm run build` works.
- No gold hex values are left in the homepage and login code (re-run the grep above).
- You checked `/` and `/login` at 360px and on desktop, in light and dark: AA contrast, visible focus rings, the 3D scene and the reduced-motion poster both look right.
- The other pages (dashboard, admin, other auth pages) are unchanged.
- You report the files changed and anything you could not verify.
