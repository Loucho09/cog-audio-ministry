# Undo toast stays 8 seconds, not 5
Date: 2026-12-02 · Status: NEEDS OWNER CONFIRMATION
Related: [[simple-ux-principles]], [[simple-ux-gaps]], [[duty-ux-simple]]

## Decision
- The week board "Assigned Carlo · Undo" toast stays 8 seconds and pauses while the pointer or keyboard focus is on it.
- Undo works only for the admin who assigned, within 10 minutes, while the duty is still "assigned" and not yet sent to the member.

## Why
- The brief said 5 seconds. The reviewer flagged that keyboard and screen-reader users can lose the button in 5 seconds (WCAG 2.2.1 timing). 8 seconds plus pause-on-focus keeps the feel and is fairer.
- Change back: one number in `resources/views/roster/board.blade.php`.
