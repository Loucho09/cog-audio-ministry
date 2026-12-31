# What we do: five lines into one
Status: done (2026-12-31), owner approved the mockup; owner check on the live page pending
Phase: 7

Related: [[00-Index]], [[Roadmap]], [[homepage-immersive]], [[clean-platinum-theme]]

Goal: less text, a premium look in the existing homepage theme, and a way from each role to the join form.

Users: visitor

Screens / routes: `/` section `#what-we-do` only (`resources/views/components/immersive/what-we-do.blade.php`, last block of `resources/css/immersive.css`).

What it does:
- Headline "Five roles. One sound." and five roles, each with a line; the five lines join into one blue line that ends at the "Join the team" button. Lines run across on PC, down on tablet and phone (below 1024px).
- Pointing at or focusing a role lights its line.
- A role opens the apply form with that role picked, through the `join:open` event (a `#join?role=` link does nothing when clicked twice). Front of House and Monitors both pick `sound`, because the form has one role for both. Without JavaScript the links go to `/join?role=...`.
- Copy: Stage "Sets everything up", Front of House "Mixes for the church", Monitors "Mixes for the singers", Livestream "Brings it home", Recording "Keeps every message". About half the words of the old section.

Approaches shown to the owner (mockups):
1. Before / during / after timeline with five cards: rejected, not premium enough.
2. Solid navy, platinum and blue panel measured at 60/30/10: rejected, too much text and not the site theme.
3. Glass panel with five lines into one: approved. 60/30/10 is kept as an order (platinum, navy, blue), not as a measured area.

Data changes: none. Permissions: none. No new packages.

Out of scope: other homepage sections, the join form, the 3D scene.
