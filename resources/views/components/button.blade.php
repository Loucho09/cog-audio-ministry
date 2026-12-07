@props([
    // When set, renders an <a>. Otherwise renders a <button type="button"> (override type via attributes).
    'href' => null,
    // primary: solid blue. ghost: hairline outline on light/dark surfaces. on-dark: outline for console bands.
    // hero-outline: outline on the hero surface (ink in light and dark, see app.css hero tokens).
    'variant' => 'primary',
    // Fader underline on hover (real pointers only, see app.css .btn-underline). Off for the hero's See Service Times.
    // Null = on for the homepage look, off for look="app".
    'underline' => null,
    // null: homepage look (rounded-console). app: V14 member/admin pages (full pill, no fader underline by default).
    'look' => null,
])

@php
    $variantClasses = match ($variant) {
        // primary-dark passes AA with white text on light; dark theme uses the light blue, so text flips to console.
        'ghost' => 'border border-control text-text hover:border-primary',
        'on-dark' => 'border border-white/25 text-white hover:border-white/60',
        'hero-outline' => 'border border-hero-outline text-hero-ink hover:border-hero-ink/60',
        default => 'bg-primary-dark text-white hover:brightness-110',
    };

    $underline = $underline ?? ($look !== 'app');

    $classes = [
        'group relative inline-flex min-h-12 items-center justify-center gap-2 overflow-hidden '.($look === 'app' ? 'rounded-full' : 'rounded-console').' px-6',
        'font-mono text-sm font-medium uppercase tracking-[0.12em] transition-colors',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background',
        $variantClasses,
    ];
@endphp

@php
    // Fader underline: scales in from the left on hover (CSS .btn-underline, gated to real pointers). Transform only.
    $underlineClass = 'btn-underline pointer-events-none absolute inset-x-6 bottom-2 h-0.5 origin-left scale-x-0 bg-current transition-transform duration-[600ms] ease-out motion-reduce:transition-none';
@endphp

@if (filled($href))
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        {{ $slot }}
        @if ($underline)
            <span aria-hidden="true" class="{{ $underlineClass }}"></span>
        @endif
    </a>
@else
    <button {{ $attributes->class($classes)->merge(['type' => 'button']) }}>
        {{ $slot }}
        @if ($underline)
            <span aria-hidden="true" class="{{ $underlineClass }}"></span>
        @endif
    </button>
@endif
