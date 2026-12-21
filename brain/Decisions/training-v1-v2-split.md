# Training: v1 / v2 split
Status: decided 2026-12-21 (owner approved the split)
Related: [[virtual-basic-training]], [[virtual-basic-training-tasks]], [[training-records]], [[Backlog]]

## Context
On 2026-12-21 the owner pasted a much bigger brief: a full learning system. Content in the database, a Filament editor, quizzes, certificates, an X32-style simulator and 7 categories.

## Decision
Split into two parts.
- **v1 (member learning path):** [[virtual-basic-training]]. Content stays in code (`config/training.php`, `lang/en/training.php`). Member progress only. Orientation gate, free-play mixer, guided lessons, member dashboard with achievements. Remaining v1 work: task 5b (move the old lessons onto the new system; Lighting and Equipment categories) and the final review.
- **v2 (admin and records):** Filament editor, content in the database, quizzes stored and scored server-side, uploads, member and ministry progress views, certificates with verification, and the remaining categories.

## Why
The member path can ship and be used now, without a database editor or certificate rules. Certificates and reports need server-side scoring, which v1 does not have.

## What it supersedes (earlier spec lines)
- "Lessons live in code" and "No Filament editor in v1": still true for v1; superseded for v2 (content moves to DB + Filament).
- "Out of scope: certificates": moved to v2.
- Old v1 lesson list (6 lessons): replaced by the 10 lessons in `config/training.php`.

## Open question for the owner
Lighting appears both in v1 (task 5b) and in the v2 list. Confirm which part goes where.

## v2 list (not started)
- Filament editor for lessons, steps and quizzes.
- Content, quizzes and uploads in the database.
- Server-side scoring (replaces client-supplied lesson scores).
- Member and ministry progress views.
- Certificates with verification.
- Remaining categories (lighting, setup, live sound, vocals; see open question).
