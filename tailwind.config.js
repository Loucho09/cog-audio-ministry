import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // Dark mode is switched by a `dark` class on <html> (set by the theme toggle).
    darkMode: 'class',

    theme: {
        extend: {
            // Token values live as CSS variables in resources/css/app.css (light in :root, dark in .dark),
            // so every token-based class switches theme automatically and opacity modifiers (e.g. text-text/70) still work.
            colors: {
                background: 'rgb(var(--color-background) / <alpha-value>)',
                surface: 'rgb(var(--color-surface) / <alpha-value>)',
                // Alternate section band (light #F8FAFC, dark #0F172A); the page itself is `background`.
                section: 'rgb(var(--color-section) / <alpha-value>)',
                // LIVE badge: red text on a soft red tint (AA in both themes).
                live: 'rgb(var(--color-live) / <alpha-value>)',
                // The pulsing LIVE dot: solid red in both themes (the text token is a pale pink in dark).
                'live-dot': 'rgb(var(--color-live-dot) / <alpha-value>)',
                'live-tint': 'rgb(var(--color-live-tint) / <alpha-value>)',
                // Admin home orange (design lock 2026-12-04): Cover / Empty spots tags, CH 02 number, part-filled counts, cover bar.
                warn: 'rgb(var(--color-warn) / <alpha-value>)',
                'warn-tint': 'rgb(var(--color-warn-tint) / <alpha-value>)',
                'warn-bar': 'rgb(var(--color-warn-bar) / <alpha-value>)',
                // Headings (light #0F172A, dark #E2E8F0). Never pure white in dark.
                text: 'rgb(var(--color-text) / <alpha-value>)',
                // Body copy (light #334155, dark #CBD5E1).
                body: 'rgb(var(--color-body) / <alpha-value>)',
                // Secondary copy, labels and captions (light #64748B, dark #94A3B8). Passes AA on background and surface.
                muted: 'rgb(var(--color-muted) / <alpha-value>)',
                // Hairlines and card borders (light #E2E8F0, dark #1E293B).
                border: 'rgb(var(--color-border) / <alpha-value>)',
                // Outline button edge (ghost): stronger than the hairline border (light #CBD5E1, dark #334155).
                control: 'rgb(var(--color-control) / <alpha-value>)',
                primary: 'rgb(var(--color-primary) / <alpha-value>)',
                // Filled buttons (#0369A1 in both themes, white text passes AA). Same value as `button`.
                button: 'rgb(var(--color-button) / <alpha-value>)',
                'primary-dark': 'rgb(var(--color-primary-dark) / <alpha-value>)',
                // Blue LED accent for live, active and next states (homepage).
                signal: 'rgb(var(--color-signal) / <alpha-value>)',
                // Dark band / dark hero surface. Same value in both themes.
                console: 'rgb(var(--color-console) / <alpha-value>)',
                // Dimmed page behind app sheets and phone menus (tokens.css --scrim: navy 40% light, slate-950 70% dark). No opacity modifier.
                scrim: 'var(--scrim)',
                // Hero surface and ink (scoped hero theme: studio grey in light, console navy in dark). See app.css.
                'hero-bg': 'rgb(var(--color-hero-bg) / <alpha-value>)',
                'hero-ink': 'rgb(var(--color-hero-ink) / <alpha-value>)',
                'hero-body': 'rgb(var(--color-hero-body) / <alpha-value>)',
                'hero-muted': 'rgb(var(--color-hero-muted) / <alpha-value>)',
                'hero-line': 'rgb(var(--color-hero-line) / <alpha-value>)',
                'hero-grid': 'rgb(var(--color-hero-grid) / <alpha-value>)',
                'hero-chip': 'rgb(var(--color-hero-chip) / <alpha-value>)',
                'hero-chip-line': 'rgb(var(--color-hero-chip-line) / <alpha-value>)',
                'hero-outline': 'rgb(var(--color-hero-outline) / <alpha-value>)',
                // Legacy stage red (dashboard and other non-homepage pages). Not used on the homepage.
                accent: 'rgb(var(--color-accent) / <alpha-value>)',
                // Deeper/lighter red for small text (eyebrows) so it passes AA on both backgrounds.
                'accent-text': 'rgb(var(--color-accent-text) / <alpha-value>)',
            },
            // One radius token for the homepage: flat cards, buttons and strips.
            borderRadius: {
                console: '6px',
                // Shared public radius steps (tokens.css). sm and md keep Tailwind's defaults; public CSS reads --r-sm / --r-md directly.
                xs: 'var(--r-xs)',
                pill: 'var(--r-pill)',
                // App shell "V14 mix" (member + admin pages only). Values live in tokens.css.
                card: 'var(--radius-card)',
                inner: 'var(--radius-inner)',
            },
            boxShadow: {
                card: 'var(--shadow-card)',
                lift: 'var(--shadow-lift)',
                e1: 'var(--e-1)',
                e2: 'var(--e-2)',
            },
            transitionDuration: {
                fast: 'var(--motion-fast)',
                base: 'var(--motion-base)',
                slow: 'var(--motion-slow)',
            },
            transitionTimingFunction: {
                'out-soft': 'var(--ease-out-soft)',
            },
            // Layer scale for fixed UI: header < menu backdrop < modal (backdrop + dialog, covers the header).
            zIndex: {
                'menu-backdrop': '40',
                header: '50',
                // Admin "View site" preview strip sits above the header; its toast above every overlay.
                'preview-banner': '55',
                'preview-toast': '110',
                modal: '60',
                // Apply form (homepage): the overlay covers the header (50); the sheet sits inside the overlay (100).
                'join-overlay': '90',
                'join-sheet': '100',
            },
            // Decorative motion only. Every use is prefixed with motion-safe: so reduced-motion users get the static design.
            keyframes: {
                equalizer: {
                    '0%, 100%': { transform: 'scaleY(0.35)' },
                    '50%': { transform: 'scaleY(1)' },
                },
                'fade-up': {
                    from: { opacity: '0', transform: 'translateY(12px)' },
                    to: { opacity: '1', transform: 'translateY(0)' },
                },
                nudge: {
                    '0%, 100%': { transform: 'translateY(0)' },
                    '50%': { transform: 'translateY(6px)' },
                },
            },
            animation: {
                equalizer: 'equalizer 1.1s ease-in-out infinite',
                'fade-up': 'fade-up 0.8s ease-out both',
                nudge: 'nudge 1.8s ease-in-out infinite',
            },
            // Focus-ring gaps match the page instead of always being white.
            ringOffsetColor: {
                DEFAULT: 'rgb(var(--color-background))',
            },
            fontFamily: {
                // Headings and body: Schibsted Grotesk (loaded from Bunny in components/public-layout).
                sans: ['"Schibsted Grotesk"', ...defaultTheme.fontFamily.sans],
                // Labels and data readouts: JetBrains Mono.
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
                // Hero wordmark only: Montserrat 800 for "COG", Allison for "Audio" (see brain/Decisions/hero-wordmark-fonts.md).
                logo: ['Montserrat', ...defaultTheme.fontFamily.sans],
                script: ['Allison', 'cursive'],
            },
        },
    },

    plugins: [forms],
};
