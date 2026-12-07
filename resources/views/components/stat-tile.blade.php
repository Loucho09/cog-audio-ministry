{{--
    V14 stat tile (app pages only, brain/Decisions/app-redesign-v14-mix.md): mono label, big mono number, optional trend and hint.
    The number is the real value in the HTML (no JS and screen readers get it); resources/js/app-motion.js counts the visible
    copy up once when it scrolls into view, never under reduced motion.

    Props:
        label           small mono uppercase label (required)
        value           the number (int/float or numeric string). Anything else is printed as-is, with no count-up.
        decimals        decimal places for the number (default 0)
        prefix, suffix  short text around the number ("%", "h")
        tone            default (heading colour) | primary (blue, for positive numbers). Never green.
        trend           short line under the number ("+3 this week")
        trendDirection  up (primary blue) | down | null (muted)
        hint            one plain sentence under it
--}}
@props([
    'label',
    'value',
    'decimals' => 0,
    'prefix' => null,
    'suffix' => null,
    'tone' => 'default',
    'trend' => null,
    'trendDirection' => null,
    'hint' => null,
])

@php
    $decimals = max(0, min(4, (int) $decimals));
    $numeric = is_int($value) || is_float($value) || (is_string($value) && is_numeric($value));
    $formatted = $numeric ? number_format((float) $value, $decimals) : (string) $value;
    $number = $numeric ? round((float) $value, $decimals) : null;
@endphp

<div data-stat-tile {{ $attributes->class(['flex flex-col gap-2 rounded-card border border-border bg-surface p-5 shadow-card sm:p-6']) }}>
    <p class="font-mono text-[0.6875rem] font-medium uppercase tracking-[0.08em] text-muted">{{ $label }}</p>

    <p @class([
        'font-mono text-4xl font-semibold leading-none tracking-tight tabular-nums sm:text-5xl',
        'text-primary' => $tone === 'primary',
        'text-text' => $tone !== 'primary',
    ])>
        <span class="sr-only">{{ $prefix }}{{ $formatted }}{{ $suffix }}</span>
        <span aria-hidden="true">{{ $prefix }}<span @if ($numeric) data-count-up="{{ $number }}" data-decimals="{{ $decimals }}" @endif>{{ $formatted }}</span>@if ($suffix)<span class="ml-0.5 text-2xl sm:text-3xl">{{ $suffix }}</span>@endif</span>
    </p>

    @if (filled($trend))
        <p @class([
            'font-mono text-xs font-medium',
            'text-primary-dark dark:text-primary' => $trendDirection === 'up',
            'text-muted' => $trendDirection !== 'up',
        ])>{{ $trend }}</p>
    @endif

    @if (filled($hint))
        <p class="text-sm text-body">{{ $hint }}</p>
    @endif
</div>
