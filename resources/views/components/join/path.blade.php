@props([
    // compact: no heading, smaller (used on the success screen).
    'compact' => false,
])

@php
    // The path from applying to serving. Plain, short lines; no church facts beyond what the ministry told us.
    $steps = [
        ['Apply', 'Tell us about you. It takes about two minutes.'],
        ['Meet the head', 'Someone from your church\'s audio team will message you.'],
        ['Orientation', 'Learn how sound, stage and livestream work together.'],
        ['Shadow a service', 'Stand beside a teammate on a Sunday and watch how it is done.'],
        ['Serve on rotation', 'Join the duty roster and serve with your team.'],
    ];
@endphp

<div {{ $attributes }}>
    @unless ($compact)
        <h3 class="t-label text-muted">Your path to serve</h3>
    @endunless
    <ol class="{{ $compact ? 'mt-3' : 'mt-6' }}">
        @foreach ($steps as [$title, $line])
            <li class="relative flex gap-4 {{ $loop->last ? '' : 'pb-6' }}">
                @unless ($loop->last)
                    <span aria-hidden="true" class="absolute bottom-0 left-[0.9375rem] top-8 w-px bg-border"></span>
                @endunless
                <span aria-hidden="true" class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-console border border-control bg-surface font-mono text-xs font-medium text-body">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <div class="min-w-0 pt-0.5">
                    <p class="font-semibold text-text"><span class="sr-only">Step {{ $loop->iteration }}: </span>{{ $title }}</p>
                    <p class="mt-0.5 text-base text-body">{{ $line }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</div>
