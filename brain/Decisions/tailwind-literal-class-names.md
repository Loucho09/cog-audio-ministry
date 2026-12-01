# Tailwind class names must be written out in full
Date: 2026-12-01
Status: accepted
Related: [[simple-ux-kit]], [[simple-ux]], [[simple-ux-principles]]

## Decision
Never build Tailwind or `@layer` class names by string concatenation in Blade (for example `tone-{{ $tone }}`). Write every full class name out literally, using a map or a `match` from the variant to the full class string.

## Why
Tailwind's content scan only keeps class names it finds as complete strings in the source files. A dynamically built name is never seen, so the build purges it.

This happened in the status pill (fixed in 2aeac07). The `tone-{$tone}` classes were purged, so every pill rendered grey. A guard test now checks that the literal class map covers every tone.

## Rule of thumb
- Good: `['done' => 'tone-done', 'waiting' => 'tone-waiting'][$tone]`
- Bad: `"tone-{$tone}"`
