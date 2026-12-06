# App redesign "V14 mix" — member pages + admin panel

> Paste into Claude Code from the project root: `Read docs/app-redesign-v14-prompt.md and follow it.`
> This is a big feature. Follow the **anti-overwhelm protocol in CLAUDE.md**: restate, mini spec, slices, go-ahead, one slice at a time.

## 0. Token rules
- Caveman mode on. No recaps, no printing whole files, no re-reading files you just wrote.
- Read narrowly: only the files the current slice needs. Never scan `vendor/`, `node_modules/`, `storage/`, `public/build`.
- `/compact` after every slice.

## 1. Goal
Restyle every **logged-in member page** and the **whole admin panel** to the layout and motion of the reference video ("Dashboard V14"), using **COG brand colors**. Phone experience must feel like an app. **Out of scope:** the public homepage (`welcome.blade.php`, hero), mail templates, `.ics` file, and any logic, routes, permissions or database.

References: `docs/design/app-redesign-v14/reference/` (7 PNGs). Use them for **layout, spacing, hierarchy and motion only, never colors.**

## 2. Owner decision: "Mix" (record it first)
Write `brain/Decisions/app-redesign-v14-mix.md` (status: accepted, 2026-12-07). It replaces older rules **for member and admin pages only** (not the homepage):

| Take from the video | Keep from COG brand |
|---|---|
| Rounder corners: cards `rounded-2xl` (16px), buttons/nav/chips full pill | Palette from `resources/css/tokens.css`: primary #0284C7, button #0369A1, signal #0EA5E9, navy dark mode #0B1120 |
| Soft shadows (`0 1px 2px rgb(15 23 42/.04), 0 8px 24px rgb(15 23 42/.06)`), 1px hairline border kept | **No gradients, no glows, no glass, no green.** Hero cards = solid `button` blue, not a gradient |
| Floating "app shell": page bg `background`, white `surface` cards with soft gaps | Fonts: Schibsted Grotesk + JetBrains Mono for numbers/times/labels |
| Pill top nav, slim icon rail, big-number stat tiles, skeleton loading, hover lift, dark-mode circle wipe | Status colors: `signal` = active/next, `warn` orange = needs action, LIVE red = problem/cover. Positive numbers = `primary` blue, not green |

Mark these as **superseded for app pages**: `card-style-and-section-rhythm` (6px/no shadow), `admin-home-design-lock` (layout only; its content rules about To-do items, pinned card, 3 activity items stay), and the 6px `rounded-console` rule in CLAUDE.md. Update the CLAUDE.md "Brand and content" section with one line pointing to the new decision. **Ask me before editing CLAUDE.md.**

Keep all owner content decisions: member dashboard **option B (big simple cards)** with the **admin announcement pinned on top**, admin To-do rules, wording already covered by tests.

## 3. Hard limits (from CLAUDE.md + decisions)
- **No new npm/composer packages.** No Tailwind 4, no `make:filament-theme`, no Framer Motion. Use Tailwind v3 + Alpine + CSS + the GSAP already installed.
- Admin panel = `AdminPanelProvider` + plain-CSS skin `resources/css/filament/admin-skin.css` (tokens only, no hex) + scoped `admin-home.css`. See `brain/Decisions/admin-panel-skin-no-tailwind4.md`.
- New tokens (radius, shadows) go in `tokens.css` once, used by both site and admin.
- Every slice: feature tests still pass (`php artisan test`), both themes work, reduced motion respected.

## 4. Shell (build first — every page uses it)

**Desktop ≥1024px**
- Top bar: logo pill (left) · centered pill nav, active = filled `text` navy pill that slides between items (Alpine + CSS transform) · search / notification bell (existing `x-notification-bell`) / help icon buttons · user chip (avatar, name, branch) with dropdown (Profile, Settings, Change password, Log out).
- Left icon rail (64px): theme toggle (sun/moon) top · page icons middle, active = filled navy circle, tooltip on hover · help + log out bottom.
- Member pill nav: Dashboard · Duties/Calendar · Scan · Notifications · Profile. Admins also see "Roster" and "Admin".

**Tablet 640–1023px**: top bar stays, pill nav becomes the icon rail only (labels in tooltips).

**Phone <640px — must feel like an app**
- Slim top bar: logo, page title, bell, avatar.
- **Bottom tab bar** (fixed, safe-area padding `env(safe-area-inset-bottom)`): Home · Duties · **Scan (big raised center button, `button` blue)** · Alerts (unread dot) · Me. Admins: replace Duties with "Admin".
- Tap targets ≥44px, body text ≥16px (no iOS zoom on inputs), no horizontal scroll at 360px, sticky primary action at the bottom of forms.
- Sheets slide up from the bottom for menus/filters instead of dropdowns.
- Pull content clear of the tab bar (`pb-24`).

**Motion (all pages)**
- Skeleton shimmer (reuse `x-skeleton`) → content fades up, stagger 40–60ms per card (GSAP or CSS, one entrance per page).
- Cards: hover lift `translateY(-3px)` + shadow, desktop only.
- Big numbers count up once.
- **Dark-mode toggle: circle wipe from the toggle button** using `document.startViewTransition` + `clip-path: circle()`; instant switch fallback when unsupported or reduced motion. Same on site and admin.
- `prefers-reduced-motion`: no lift, no count-up, no wipe.

## 5. Pages

### Member (logged in)
| Page | URL | V14 treatment |
|---|---|---|
| Dashboard | `/dashboard` | "Good morning, {first name}" + date · pinned admin announcement card on top (solid blue, like the Rewards hero card) · option B big cards: Next duty (big date/time, role, confirm/decline/swap), This week's events, Announcements, Gear on loan · stat tiles row (duties this month, pending swaps, items borrowed) |
| Notifications | `/notifications` | Messages-style list: All / Unread tabs, grouped by Today / Earlier, icon + text + time, mark-all-read pill. Phone: full-width rows, swipe-free (buttons) |
| Profile | `/profile` | Header card with avatar, name, branch, role chips · skills/training as chip list · sections as cards |
| Settings | `/settings` | Grouped cards with **toggle rows** like the video's "Card controls" (notifications, theme, etc.) |
| Change password | `/change-password` | Single centered card, show/hide (existing `x-password-input`), strength hint, sticky save on phone |
| Equipment scanner | `/scan` | Full-screen camera on phone, rounded viewfinder frame, torch/flip pills, "Type code instead" link. Desktop: centered card |
| Equipment item | `/e/{qr_token}` | Like the video's **Manage** page: big item card (photo/icon, name, status chip, who has it, due date) + 2–4 action tiles (Borrow / Return / Report problem). Phone: action as big bottom button |
| Confirm password, Verify email | `/confirm-password`, `/verify-email` | Same auth card style as login (guest layout), logo on top |

### Admin — outside Filament
| Page | URL | V14 treatment |
|---|---|---|
| Roster board | `/roster` | Same shell. Week columns as cards, duty seats as pill chips, drag-and-drop on desktop. **Phone: no drag** — tap a seat → bottom sheet to pick a member. Horizontal week scroll with snap |
| QR labels | `/admin/equipment/labels` | Shell on screen only. **Print stylesheet untouched** — labels must print exactly as today. Check with print preview |

### Admin — Filament `/admin` (skin only, no resource logic changes)
- Panel: `->sidebarCollapsibleOnDesktop()` so the sidebar collapses to the V14 icon rail; topbar restyled to the pill look; keep existing navigation groups.
- **Overview `/admin`**: greeting + stat tiles row (big mono numbers) · pinned card · To-do card (existing rules) · Recent activity · chart card in the video's bar style (brand blue + navy bars, no green).
- **Reports**: cards grid, each with download pill.
- **All list pages** (Announcements, Branches, Duty roles, Duty swaps, Equipment, Events, Gallery images, Join applications, Services, Skills, Team members, Training records, Users): table inside a rounded card, pill search + filter, soft row hover, status pills. Phones keep the existing **stacked cards** (admin-skin.css section 10) restyled to V14.
- **Create / Edit / View**: form sections as rounded cards, toggles like "Card controls", sticky save bar on phone. Join applications view: big Approve / Reject buttons.
- Do it by **CSS variables + `.fi-*` overrides** in `admin-skin.css`, not by publishing Filament views (only if unavoidable, and ask first).

## 6. Work order (one slice ≈ ≤5 files, test + commit each)
1. Decision file + tokens (radius, shadows, motion durations) in `tokens.css`. **Show me, wait for OK.**
2. Shared Blade components: `x-app-shell`, `x-pill-nav`, `x-icon-rail`, `x-bottom-tabs`, `x-stat-tile`, `x-toggle-row`, `x-sheet`; update `x-card`, `x-button`, `x-skeleton`.
3. Theme wipe (site + admin).
4. Member: Dashboard → Notifications → Profile/Settings/Change password → Scan + Equipment item → auth pages.
5. Roster board (desktop + phone sheet) → QR labels (screen only).
6. Filament: panel provider + admin-skin tokens → Overview → list pages → forms → Reports.
7. Final QA (below).

## 7. Check every slice (skills)
- **Taste Skill** (`design-taste-frontend`): direction check at slice 1 and 2 only.
- **Web Design Guidelines**: audit each finished page; fix findings.
- **Playwright CLI**: log in with the demo accounts in `brain/Demo-Accounts.md` (member, branch-admin, super-admin) and screenshot each page at **390, 834, 1440** px, light + dark, into `docs/design/app-redesign-v14/built/`. Compare with `reference/`. Phone checks: no horizontal scroll at 360px, bottom tabs don't cover content, keyboard doesn't hide the save button.
- `php artisan test` green before every commit.

## 8. Done when
- All pages in section 5 use the shell, both themes, three widths, with screenshots saved.
- No hex colors outside `tokens.css`; no green; no gradients.
- QR labels print the same as before.
- `brain/Features/app-redesign-v14.md` + Tasks + Decision written; brain-keeper updated the index.
