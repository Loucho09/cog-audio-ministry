{{-- Services this week (design lock): name, one small bar per seat, mono count. PC: up to 5 rows, "Week board" top right and "+ N more (Sunday) services".
     Tablet and phone: 4 rows and "Open week board" at the bottom. Bars: filled = primary, cover pending = orange, empty = light grey.
     Count: full = blue "4/4", short = orange-red "2/4", cover pending = "COVER" (PC) / "CVR". $services = Collection<ServiceFill> (AdminOverview). --}}
@php
    $pcRows = 5;
    $smallRows = 4;
    $shown = $services->take($pcRows);
    $rest = $services->slice($pcRows);
    $tz = config('app.timezone');
    $allSunday = $rest->every(fn ($fill) => $fill->event->starts_at->copy()->timezone($tz)->isSunday());
    $cell = fn (int $index) => $index >= $smallRows ? 'hidden xl:flex' : 'flex';
@endphp
<section aria-labelledby="services-heading" data-services class="flex min-w-0 flex-col gap-3 rounded-console border border-border bg-surface p-3.5 md:p-4 xl:px-[1.125rem] dark:border-control">
    <div class="flex items-center justify-between gap-3">
        <h2 id="services-heading" class="text-[1.0625rem] font-bold text-text md:text-base xl:text-[1.0625rem]">{{ __('terms.admin_home.services') }}</h2>
        <a href="{{ $links['board'] }}" class="hidden min-h-11 items-center text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark xl:inline-flex dark:text-primary">{{ __('terms.admin_home.week_board') }}</a>
    </div>

    @if ($services->isEmpty())
        <p data-services-empty class="text-sm text-body">{{ __('terms.admin_home.services_none') }}</p>
    @else
        <div class="grid grid-cols-[minmax(0,1fr)_5.625rem_2.5rem] items-center gap-x-2.5 gap-y-2.5 text-sm md:grid-cols-[minmax(0,1fr)_5rem_2.5rem] md:text-[0.8125rem] xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_3.375rem] xl:gap-x-3 xl:text-sm">
            @foreach ($shown as $fill)
                @php
                    $blue = max($fill->filled - $fill->cover, 0);
                    $count = match (true) {
                        $fill->cover > 0 => 'text-warn',
                        $fill->total > 0 && $fill->filled >= $fill->total => 'text-primary-dark dark:text-primary',
                        $fill->total === 0 => 'text-body',
                        default => 'text-warn',
                    };
                @endphp
                <span data-service-row class="{{ $cell($loop->index) }} min-w-0 text-text">
                    <span class="truncate xl:hidden">{{ \App\Support\ServiceLabel::for($fill->event, \App\Support\ServiceLabel::MEDIUM) }}</span>
                    <span class="hidden truncate xl:inline">{{ \App\Support\ServiceLabel::for($fill->event) }}</span>
                </span>
                <span role="img" aria-label="{{ __('terms.admin_home.bar_label', ['filled' => $fill->filled, 'total' => $fill->total]) }}" class="{{ $cell($loop->index) }} h-2 gap-[3px]">
                    @for ($i = 0; $i < $blue; $i++)<span class="flex-1 rounded-[1px] bg-primary"></span>@endfor
                    @for ($i = 0; $i < $fill->cover; $i++)<span class="flex-1 rounded-[1px] bg-warn-bar"></span>@endfor
                    @for ($i = 0; $i < $fill->empty; $i++)<span class="flex-1 rounded-[1px] bg-border dark:bg-control"></span>@endfor
                </span>
                <span class="{{ $cell($loop->index) }} justify-end font-mono text-[0.6875rem] tracking-[0.06em] {{ $count }}">
                    @if ($fill->cover > 0)
                        <span class="xl:hidden">{{ __('terms.admin_home.cover_flag_short') }}</span><span class="hidden xl:inline">{{ __('terms.admin_home.cover_flag') }}</span>
                    @else
                        {{ $fill->filled.'/'.$fill->total }}
                    @endif
                </span>
            @endforeach
        </div>
        @if ($rest->isNotEmpty())
            <p class="hidden text-[0.8125rem] text-body xl:block">{{ __($allSunday ? 'terms.admin_home.more_sunday_services' : 'terms.admin_home.more_services', ['count' => $rest->count()]) }}</p>
        @endif
    @endif

    <a href="{{ $links['board'] }}" class="inline-flex min-h-11 items-center self-start text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark xl:hidden dark:text-primary">{{ __('terms.admin_home.open_week_board') }}</a>
</section>
