# App redesign "V14 mix" (member pages + admin panel)
Date: 2026-12-07
Status: accepted (owner brief `docs/app-redesign-v14-prompt.md`)
Related: [[app-redesign-v14]], [[card-style-and-section-rhythm]], [[admin-home-design-lock]], [[admin-panel-skin-no-tailwind4]], [[dark-palette-navy]], [[homepage-console-brand]]

## Context
The owner wants every logged-in member page and the whole admin panel to use the layout and motion of the reference video "Dashboard V14" (`docs/design/app-redesign-v14/reference/`, 7 PNGs), while keeping the COG brand colors. The phone experience must feel like an app. The reference is used for layout, spacing, hierarchy and motion only, never its colors (its orange and green are not used).

## Decision: "Mix"
Applies to **member and admin pages only**. The public homepage (`welcome.blade.php`, hero), mail templates and the `.ics` file keep their current rules.

| Take from the video | Keep from the COG brand |
|---|---|
| Rounder corners: cards 16px (`rounded-card`), buttons, nav and chips full pill (`rounded-full`) | Palette from `resources/css/tokens.css`: primary #0284C7, button #0369A1, signal #0EA5E9, navy dark mode #0B1120 |
| Soft shadows (`shadow-card`: `0 1px 2px rgb(15 23 42/.04), 0 8px 24px rgb(15 23 42/.06)`), 1px hairline border kept | No gradients, no glows, no glass, no green. Hero cards are solid `button` blue, not a gradient |
| Floating "app shell": page bg `background`, `surface` cards with soft gaps | Fonts: Schibsted Grotesk; JetBrains Mono for numbers, times and labels |
| Pill top nav, slim icon rail, big-number stat tiles, skeleton loading, hover lift, dark-mode circle wipe | Status colors: `signal` = active/next, `warn` orange = needs action, LIVE red = problem/cover. Positive numbers are `primary` blue, not green |

Tokens (one place, `resources/css/tokens.css`, used by site and admin skin): `--radius-card` 16px, `--radius-inner` 12px, `--shadow-card`, `--shadow-lift`, `--motion-fast/base/slow/wipe`, `--motion-stagger`, `--ease-out-soft`. Tailwind keys: `rounded-card`, `rounded-inner`, `shadow-card`, `shadow-lift`, `duration-fast/base/slow`, `ease-out-soft`.

Motion: one entrance per page (skeleton, then fade-up with 40-60ms stagger), desktop-only hover lift (-3px), count-up for big numbers once, dark-mode circle wipe from the toggle (`document.startViewTransition` + `clip-path: circle()`), instant switch when unsupported. `prefers-reduced-motion`: no lift, no count-up, no wipe.

Hard limits: no new npm/composer packages, Tailwind v3 + Alpine + CSS + the GSAP already installed. Admin stays on `AdminPanelProvider` + the plain-CSS skin ([[admin-panel-skin-no-tailwind4]]).

## Supersedes (for app pages only)
- [[card-style-and-section-rhythm]]: the 6px / no-shadow card rule. Still applies to the homepage.
- [[admin-home-design-lock]]: layout only. Its content rules (To-do items, pinned card, 3 activity items) stay.
- The 6px `rounded-console` rule in `CLAUDE.md` "Brand and content": homepage only from now on.
- The session 25/26 "dashboard reference look" (orange hero, never committed, not on this branch): replaced by this decision.

## Kept owner decisions
- Member dashboard option B (big simple cards) with the admin announcement pinned on top ([[member-dashboard-b]]).
- Admin To-do rules and all wording already covered by tests.
