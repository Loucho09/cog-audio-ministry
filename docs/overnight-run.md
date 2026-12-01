# Overnight run: work until done while I sleep

This file **overrides the "wait for my approval / ask me" steps** in `docs/simple-ux-prompt.md`, for tonight only. I'm asleep and can't answer, so don't stop to ask. Make the safest reasonable choice, write it down, and keep going.

Follow everything else in `docs/simple-ux-prompt.md`: the design principles, the glossary, the architecture rules, the slices, the tests, Pint, the reviewer agent and the brain updates.

---

## Hard safety rules (never break these)

1. **Never merge into `main`. Never push to `main`. Never force-push.** Push only the `feature/...` branches.
2. **Never merge the unmerged branches** (`equipment-qr-loans`, `equipment-scanner`, `training-records`, `auth-dashboard-redirect` or any others). Just report on them in Step 0.
3. **No schema changes:** no new migrations, tables or columns. If a slice truly needs one, stop that slice, write the reason and the migration you'd propose in the report, and move on to the next slice.
4. **Never delete data, never run `migrate:fresh`, `db:wipe` or seeders against the real local database.** Tests use the testing database only.
5. **Don't push a branch if anything fails.** If a slice's tests, Pint, the build or the reviewer fail and you can't fix them within 3 tries, leave the branch unpushed, write exactly what failed (in any feature, not only this one) in the report, and move on.
6. Don't install new packages. Don't change `.env`, CI or deploy config.

---

## Decisions you make yourself (write each one in the report and in `brain/Decisions/`, marked "NEEDS OWNER CONFIRMATION")

- **Spec drift on claim:** keep the code's current behavior (`DutySwapService::claim()` blocks branch admins) and update `duty-swaps.md` to match. Mark it for me to confirm.
- **Interfaces you would normally propose first** (`MemberTodo`, `AdminTodo`, `copyWeek`, the week-board query): design them, write them in the phase spec with their parameters, return values and errors, then build them. Keep them small and read-only where the prompt says read-only.
- **Wording:** use the glossary. When unsure, pick the plainer word.

---

## Order for tonight

1. **Step 0:** the branch report only (no merges).
2. **Phase 1:** the shared kit, plus the `/dev/kit` page (local only).
3. **Phase 2:** the member home, "What do I need to do?". Only include sources that exist on `main`. If borrowed gear lives only on an unmerged equipment branch, leave a clear TODO hook, skip that source and note it.
4. **Phase 4 v1:** the member duty card and the cover request with the 3-step tracker.
5. **Phase 3:** the admin to-do inbox (`main` sources only).
6. **Phase 4 v2:** the admin week board.
7. **Phase 7:** join and first login wording.
8. **Phase 6:** the announcements part only (preview, Post now / Schedule / Save draft).

**Skip Phase 5 (equipment) and the training part of Phase 6** tonight. They depend on unmerged branches. Write a ready-to-run plan for them in `brain/Tasks/` instead.

**For each phase:**
- create its own branch from `main`: `feature/simple-ux-kit`, `feature/simple-ux-member-home`, `feature/duty-ux-simple` and so on;
- stack a branch on the previous one only if it really needs its code, and say so in the report;
- write the spec and the slices in the brain first, then build slice by slice;
- tests for every slice: the happy path plus an authorization/branch-scoping failure;
- then Pint, then the reviewer agent, then fix what the reviewer finds, then commit;
- push the branch only if everything passes.

If you run low on context, compact and continue from the brain notes. If one phase is blocked, skip to the next one. **Don't stop early.**

---

## Morning report (required, the last thing you do)

Create `brain/Reports/overnight-2026-12-02.md` and keep it short and scannable:

1. **Step 0:** for each unmerged branch, its status and what it needs to merge.
2. **Done:** one line per phase and slice, with the branch, the commit hash, whether it was pushed, and a test count.
3. **Failed or skipped:** what failed, where, the exact error, and your suggested fix. Include failures in other features that showed up in the full test run.
4. **Decisions that need my OK** (the NEEDS OWNER CONFIRMATION list).
5. **Proposed schema changes**, if any (not applied).
6. **Screenshots:** where they're saved (360px and desktop, light and dark) for the kit page, the member home, the duty card, the cover tracker and the week board.
7. **What to do next, in order.**

End your final chat message with the path to this report.
