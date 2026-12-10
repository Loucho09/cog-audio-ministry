# Roster export decisions
Date: 2026-12-10. Owner answered in chat. Related: [[roster-export]], [[duty-roster]], [[clean-platinum-theme]]

1. **PDF via `barryvdh/laravel-dompdf`** (new Composer package). Why: one tap must give a real .pdf on phones; the browser print box is clumsy and differs per browser. Picture (PNG) is drawn in the browser (no package); Excel is CSV (no package, same as Reports).
2. **Admins are never blocked by overlapping times.** The picker shows "Also serving <time> · <role>" instead of "busy". Why: owner wants the same person on several services the same day (e.g. both Christmas Cantata slots). Away and "said no" still block. Member swaps keep the overlap rule.
3. **Branch** `feature/roster-export` from `feature/remove-admin-login` (merge that first).
4. **Look scope:** the homepage Clean Platinum look (frosted cards, pill buttons, navy/light solid buttons, blue accent) applies to the `/roster` page content only. Admin top bar and rail unchanged. This widens [[clean-platinum-theme]] (was `/` and `/login` only) to the roster content. No orange/amber: "needs someone" uses blue dashed outlines.
5. **Export sheet keeps the owner's yellow spreadsheet look** by default (option: Ministry blue). It is a printed document, not a page, so the theme rules do not apply to it.
6. **Preacher** is a new optional field per event (string 60), shown on the export.
7. **Main/Mid slot rule confirmed** by owner; plus a free per-event **slot label** (AM, PM, Main slot, Mid slot or any text) that overrides the automatic header. Titles (Bro., Sis., Ptr. …) are skipped when printing first names.
