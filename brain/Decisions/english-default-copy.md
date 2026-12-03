# English is the default copy; no Tagalog in lang/en
Date: 2026-12-03
Status: accepted (owner instruction)
Related: [[account-settings]], [[member-dashboard-b]], [[simple-ux-principles]], [[member-home-todo-count]]

## Context
`lang/en` and one view held Tagalog lines ("May :count kang gagawin ngayon", "Wala kang kailangang gawin ngayon. Salamat!", "Salamat!", "Salamat pa rin!"). The owner wants English for everyone by default; Tagalog will come later as a per-account language setting ([[account-settings]], `lang/tl`).

## Decision
All user-facing copy in `lang/en`, views and app messages is English:
- `terms.home.count`: "You have :count thing to do today|You have :count things to do today" (plural form so 1 reads "1 thing"; views use `trans_choice`).
- `terms.todo.all_set`: "You're all set for today. Thank you!"
- `terms.inbox.all_clear`: "Nothing needs you right now. Thank you!"
- `join.success`: "Thank you! We'll message you within the week."; new `join.thanks_name` "Thank you, :name!" replaces the hardcoded "Salamat, {name}!" in the join form view.
- `DutySwapService::claim` race message: "Someone already covered this. Thank you anyway!" (outside lang/en but user-facing, so changed too).

## Consequences
- Older notes and prompts that quote the Tagalog lines (simple-ux-principles rule 5 "Say Salamat!", member-dashboard-b spec, simple-ux-gaps, overnight report, docs prompts) are historical; this note supersedes them for copy.
- Tagalog strings belong in `lang/tl/*.php` when [[account-settings]] is built.
