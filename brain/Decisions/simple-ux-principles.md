# Simple UX principles (non-tech users)
Date: 2026-12-01
Status: accepted 2026-12-01 (owner brief "Simple UX for non-tech users"; colours and timing decided below)
Feature: [[simple-ux]] · Words: [[Glossary]]

## Why
Most members and branch admins are volunteers, many on cheap phones, many more comfortable in Tagalog than in English. Today's app pages use developer words (swap, claim, slot, assignment, return condition) and status colours with no icon. Daily tasks are split between Blade pages and Filament. People should open the app and know what to do in a few seconds.

## Principles
1. **"What do I need to do?" first.** Every screen opens with the person's next action. One main button per card. Secondary actions are plain links or sit behind "More".
2. **Status = colour + icon + word.** Never colour alone. One shared `<x-status-pill>` with four tones: **Done**, **Waiting**, **Needs you**, **Info**. It must read well in light and dark mode (WCAG AA text contrast).
3. **Plain words everywhere.** Use the words in [[Glossary]]. Enum values, column names, route names and class names stay as they are. Only the labels change, and labels live in `lang/en/` (one place).
4. **Big and small-screen safe.** Tap targets 44px or more (we already use `min-h-12` = 48px on buttons). Every page works at 360px with no sideways scroll.
5. **Warm, Tagalog-friendly copy.** Short sentences, everyday English, no idioms that do not translate. Say "Salamat!" where it fits. Never blame the user ("That email is already with us. Try logging in." rather than "Duplicate entry").
6. **Console brand tokens.** `rounded-console`, 1px borders, mono labels, no gradients or glows. Status tones get their own theme tokens (light and dark values in `resources/css/app.css`), not hard-coded hex.
7. **Daily work on simple Blade pages; Filament only for rare setup.** Members and admins do daily tasks (reply to duties, approve covers, review join requests, check gear) on Blade pages. Filament stays for setup: branches, services, skills, equipment list, users, gallery.

## What stays the same
- Database, enums, routes, policies, branch scoping ([[BelongsToBranch]] `visibleTo`), tests that hit module interfaces.
- Homepage brand rules ([[homepage-console-brand]]) and the hero exceptions.

## Status colours (owner decision 2026-12-01): brand-only set
No green or amber anywhere in the app.
| Tone | Colour (theme token) | Icon | Style |
|---|---|---|---|
| Done | `primary` blue | check | primary tint fill, primary border |
| Needs you | `accent` red (app pages only, never the homepage) | alert | accent tint fill, accent border |
| Waiting | grey outline (`border` / `muted`) | clock | transparent fill, 1px grey border |
| Info | grey / console fill (`text` at low opacity) | info | soft grey fill |
- `signal` (#0EA5E9) stays an LED accent only (live / next / active dot). Never a status colour.
- Theme tokens from `resources/css/app.css` only, no hard-coded hex. Flat, 1px border, `rounded-console`, mono label text.
- Must pass WCAG AA contrast in light and navy dark mode (checked on `/dev/kit`).

## Timing (owner decision 2026-12-01)
Runs before Phase 6 reports, so reports are built with the kit from the start.

## Return condition labels (owner decision 2026-12-01)
One button per existing `return_condition` value, label says exactly what it means: Good (`ok`) / Missing a part (`missing_parts`) / Damaged (`damaged`). Not "Small problem". No database change.
