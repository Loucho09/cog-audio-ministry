# feature-lead is the default subagent for features and UI/UX
Date: 2026-12-03
Status: accepted
Related: [[admin-dashboard-mix]], [[Subagents]]

## Context
Feature work and UI/UX were split between `fullstack`, `frontend-builder` and `backend-builder`. Choosing the right one each time was slow.

## Decision
The owner made `feature-lead` the default subagent for features and UI/UX (2026-12-03). Run `reviewer` after each feature. Use `brain-keeper` for notes.

## Why
One default lead for features keeps the build-review-record loop in one place.

## Consequences
- Agent doc added in commit 61ad358.
- Backend-only or front-end-only slices can still use the narrower builders.

Date: 2026-12-03
Link: [[admin-dashboard-mix]]
