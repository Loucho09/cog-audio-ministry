{{--
    Action card: the person's next step in one place.
    Title (heading, heading-level 2|3|4, default 3), optional one-line hint ("what to do"), optional status pill (tone + status word).
    Slots: default (optional body), meta (small mono line, e.g. time and place), action (the ONE main button, full width on phones),
    secondary (a plain link, lighter than the main button). Flat card: 1px border, rounded-console, no shadow.
    Main button: use <x-primary-button> for forms (submit) or <x-site.button href="..."> for links. Both are 44px+.
    Put the button (or the <form>) directly in the action slot: the 44px min height only reaches direct children.
    Status pill: shown when tone or status is given; a status word without a tone uses the info tone.
--}}
@props(['title', 'hint' => null, 'tone' => null, 'status' => null, 'headingLevel' => 3])

@php
    // Whitelisted, so the dynamic <h{level}> tag below is safe. Keep its open and close tags in sync.
    $level = in_array((int) $headingLevel, [2, 3, 4], true) ? (int) $headingLevel : 3;
    $pillTone = filled($tone) ? $tone : (filled($status) ? 'info' : null);
    $hasBody = ! $slot->isEmpty();
    $hasMeta = isset($meta) && $meta->isNotEmpty();
    $hasAction = isset($action) && $action->isNotEmpty();
    $hasSecondary = isset($secondary) && $secondary->isNotEmpty();
@endphp

<article {{ $attributes->merge(['class' => 'rounded-console border border-border bg-surface p-4 sm:p-5']) }}>
    <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2">
        <h{{ $level }} class="min-w-0 text-lg font-semibold leading-snug text-text">{{ $title }}</h{{ $level }}>
        @if ($pillTone)
            <x-status-pill :tone="$pillTone" :label="$status" size="sm" />
        @endif
    </div>

    @if (filled($hint))
        <p class="mt-1 text-sm text-text">{{ $hint }}</p>
    @endif

    @if ($hasMeta)
        <p class="mt-2 font-mono text-xs uppercase tracking-[0.12em] text-muted">{{ $meta }}</p>
    @endif

    @if ($hasBody)
        <div class="mt-3 text-sm text-text">{{ $slot }}</div>
    @endif

    @if ($hasAction || $hasSecondary)
        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-4">
            @if ($hasAction)
                <div class="w-full sm:w-auto [&>*]:min-h-11 [&>*]:w-full sm:[&>*]:w-auto">{{ $action }}</div>
            @endif

            @if ($hasSecondary)
                <div class="text-center text-sm text-muted sm:text-left [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_a]:underline [&_a]:underline-offset-4 [&_a]:hover:text-text [&_a]:rounded-console [&_a:focus-visible]:outline-none [&_a:focus-visible]:ring-2 [&_a:focus-visible]:ring-primary [&_a:focus-visible]:ring-offset-2 [&_a:focus-visible]:ring-offset-surface">{{ $secondary }}</div>
            @endif
        </div>
    @endif
</article>
