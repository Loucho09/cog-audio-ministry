# Hero wordmark fonts
Date: 2026-11-29
Status: accepted

## Decision
The hero wordmark is text, not an image. "COG" uses Montserrat 800 (matches the official logo), "Audio" uses Allison (script), "MINISTRY" uses Schibsted Grotesk. Both new fonts load from Bunny.

Update 2026-11-29: fonts self-hosted, see [[self-hosted-fonts]]. Tailwind families: `font-logo` (Montserrat), `font-script` (Allison).

## Scope
Hero wordmark only. Everything else stays Schibsted Grotesk and JetBrains Mono.

## Amends
CLAUDE.md "No script font": exception for the word "Audio" in the hero wordmark. Same idea as [[hero-join-brand-exception]]. No new packages (web fonts).

Related: [[hero-css-console]], [[homepage-console-brand]]
