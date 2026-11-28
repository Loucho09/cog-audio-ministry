{{-- Impact strip: a few honest numbers. The years stat only shows when the owner sets it in config. --}}
@props(['servicesPerWeek' => 0, 'churchesCount' => 0])

@php
    $stats = [
        ['value' => (int) $churchesCount, 'label' => 'Churches served'],
        ['value' => (int) $servicesPerWeek, 'label' => 'Services every week'],
        ['value' => (int) config('ministry.years_serving'), 'label' => 'Years serving'],
    ];
    $stats = array_values(array_filter($stats, fn ($stat) => $stat['value'] > 0));
    $gridCols = match (count($stats)) {
        3 => 'sm:grid-cols-3',
        2 => 'grid-cols-2',
        default => '',
    };
    // Stats sit in a half-width column on lg, so three cards need a smaller number and tighter padding.
    $lgCard = count($stats) === 3 ? 'lg:px-4 lg:py-8' : 'lg:px-8 lg:py-10';
    $lgNumber = count($stats) === 3 ? 'lg:text-6xl' : 'lg:text-7xl';
@endphp

@if (count($stats) > 0)
    <section id="impact" data-reveal aria-labelledby="impact-title" class="relative isolate overflow-hidden bg-background py-20 sm:py-24 lg:py-32">

        {{-- Thin primary-to-accent light bar on the top edge, and a subtle backdrop. Decorative. --}}
        <span aria-hidden="true" class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-primary to-accent"></span>
        <x-site.section-backdrop variant="vignette" />

        <div class="relative mx-auto max-w-7xl px-5 text-center sm:px-6 lg:px-8">
            <div class="lg:grid lg:grid-cols-2 lg:items-center lg:gap-16">
                <x-site.section-header
                    id="impact-title"
                    eyebrow="Our impact"
                    title="Every sermon, every song, heard clearly."
                    align="split"
                />

                <dl class="mx-auto mt-12 grid max-w-3xl gap-4 text-center sm:mt-16 sm:gap-6 lg:mt-0 lg:max-w-none lg:gap-6 {{ $gridCols }}">
                @foreach ($stats as $stat)
                    {{-- Stat card: white in light mode, with a thin stage-colour bar on top. --}}
                    <div data-tilt class="relative flex flex-col-reverse items-center gap-1 overflow-hidden rounded-3xl border border-border bg-surface px-3 py-6 shadow-sm sm:px-6 sm:py-7 dark:bg-surface/60 {{ $lgCard }}">
                        <span aria-hidden="true" class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-primary to-accent"></span>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-body sm:text-sm">{{ $stat['label'] }}</dt>
                        <dd
                            x-data="{ shown: 0, target: {{ $stat['value'] }} }"
                            x-init="
                                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { shown = target; return; }
                                const duration = 1000;
                                const start = performance.now();
                                const tick = (now) => {
                                    const progress = Math.min((now - start) / duration, 1);
                                    shown = Math.round(target * progress);
                                    if (progress < 1) requestAnimationFrame(tick);
                                };
                                requestAnimationFrame(tick);
                            "
                            class="pb-1 text-5xl font-extrabold tabular-nums text-primary-dark dark:text-primary sm:text-6xl {{ $lgNumber }}"
                        >
                            <span x-text="shown" aria-hidden="true">{{ $stat['value'] }}</span>
                            <span class="sr-only">{{ $stat['value'] }}</span>
                        </dd>
                    </div>
                @endforeach
                </dl>
            </div>
        </div>
    </section>
@endif
