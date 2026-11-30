# Apply sheet teleported to body
Status: accepted
Date: 2026-11-30
Related: [[apply-flow-v2]], [[join-modal-fix-and-audit]], [[homepage-redesign]]

## Problem
On phones and tablets the Apply sheet appeared trapped inside the Join section. It did not cover the full screen.

## Root cause
- `section#join` has `content-visibility: auto` below 1024px (`app.css`, rule `.signal-wrap > section:not(:first-child)`).
- `content-visibility: auto` implies layout and paint containment.
- Containment makes the section the containing block for `position: fixed` descendants and clips them.
- Checked in a browser by walking the ancestors at 390, 768 and 1024px.
- No GSAP or Lenis transform, `filter` or `will-change` is involved.

## Earlier fix (rejected as the long-term fix)
- Commit `7d6784d` moved the host node to `<body>` in JS after init.
- This works but is fragile: it depends on init order and on the DOM not being re-rendered.

## Decision
- Render the sheet with `<template x-teleport="body">`, so it lives outside every section from the start.
- No JS move after init.

## Rule
- Never put a modal or overlay inside a section.
- Overlays use the z tokens `join-overlay` (90) and `join-sheet` (100).
