# Training: v1 / v2 split
Status: decided 2026-12-21 (owner approved the split); v2 plan approved 2026-12-21, slice 1 done on `feature/training-v2`
Related: [[virtual-basic-training]], [[virtual-basic-training-tasks]], [[training-records]], [[Backlog]]

## Context
On 2026-12-21 the owner pasted a much bigger brief: a full learning system. Content in the database, a Filament editor, quizzes, certificates, an X32-style simulator and 7 categories.

## Decision
Split into two parts.
- **v1 (member learning path):** [[virtual-basic-training]]. Content stays in code (`config/training.php`, `lang/en/training.php`). Member progress only. Orientation gate, free-play mixer, guided lessons, member dashboard with achievements. Task 5b done 2026-12-21. Remaining v1 work: the whole-diff reviewer pass (task 7).
- **v2 (admin and records):** Filament editor, content in the database, quizzes stored and scored server-side, uploads, member and ministry progress views, certificates with verification, and the remaining categories.

## Why
The member path can ship and be used now, without a database editor or certificate rules. Certificates and reports need server-side scoring, which v1 does not have.

## What it supersedes (earlier spec lines)
- "Lessons live in code" and "No Filament editor in v1": still true for v1; superseded for v2 (content moves to DB + Filament).
- "Out of scope: certificates": moved to v2.
- Old v1 lesson list (6 lessons): replaced by the 10 lessons in `config/training.php`.

## Settled 2026-12-21
Lighting is v2: there are no lighting controls to teach with. It is not in v1.

## v2 plan (approved 2026-12-21)
Four slices, then content categories. Slice list and status: [[virtual-basic-training-tasks]].
1. Server-side lesson quiz scoring (done, `feature/training-v2`). Replaces client-supplied quiz results.
2. Content in the database + Filament editor (lesson text, quiz questions, order, publish). Mixer step definitions stay in code: predicate JSON is too fragile to edit. Done 2026-12-21. Editor is super-admin only, since lessons are global (branch admins get 403).
3. Member and ministry progress views (branch-scoped in Filament). Done 2026-12-21 (branch `feature/training-v2-progress`): member hub shows quiz and passed dates; admin page is read-only, super-admin sees all, branch admins see only their own branch.
4. Done 2026-12-21 (branch `feature/training-certificates`): certificates with verification code and public verify page; practical confirmed by an admin, never by the member themselves; attempt cooldown. Revoke is super-admin only and permanent. Details: [[virtual-basic-training]] V2.
- Later, after Audio Head content: lighting, setup, live sound, vocals.

## Honest scoring limit (2026-12-21)
The server cannot verify what a member did on the mixer; it runs in the browser. Certificates mean: orientation quiz passed, every lesson quiz passed server-side, and the Audio Head confirmed the practical test in Filament. No certificate claims the simulator proved anything.
