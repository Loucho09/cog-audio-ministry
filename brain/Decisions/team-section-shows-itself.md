# Team section shows itself
Date: 2026-12-11
Status: approved by owner (2026-12-11)
Feature: [[team-and-photo-fix]]

## Decision
- The `MINISTRY_SHOW_TEAM` flag is removed.
- The homepage Team section and its menu links show when at least one person is featured and published.
- To hide the section, unfeature everyone.

## Why
- A person was added but nothing appeared, and nothing said why.
- The flag was off on the live site, and the admin form did not say so.

## Notes
- Publishing rule unchanged: a branch admin's person waits for the super-admin.
- The Team list says where each person stands: "On the homepage", "Waiting for super-admin", or "Not featured".
