{{-- Services this week with fill bars. $services = Collection<ServiceFill> (AdminOverview). First 6, then "+ N more" to the board. Bars: filled = primary, cover = live tint, empty = border. --}}
@php
    $shown = $services->take(6);
    $rest = $services->count() - $shown->count();
    $tz = config('app.timezone');
@endphp
<section aria-labelledby="services-heading" data-services class="flex flex-col gap-3 rounded-console border border-border bg-surface px-[1.125rem] py-4">
    <div class="flex items-center justify-between gap-3">
        <h2 id="services-heading" class="text-[1.0625rem] font-bold text-text">{{ __('terms.admin_home.services') }}</h2>
        <a href="{{ $links['board'] }}" class="hidden min-h-11 items-center text-sm font-semibold lg:inline-flex text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">{{ __('terms.admin_home.week_board') }}</a>
    </div>

    @if ($services->isEmpty())
        <p class="text-sm text-body">{{ __('terms.admin_home.services_none') }}</p>
    @else
        <ul class="flex flex-col gap-3">
            @foreach ($shown as $fill)
                @php
                    $start = $fill->event->starts_at->copy()->timezone($tz);
                    $emptyBars = max($fill->total - $fill->filled - $fill->cover, 0);
                @endphp
                <li class="grid grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_3.5rem] items-center gap-x-3 text-sm">
                    <a href="{{ $fill->url }}" class="min-w-0 truncate text-text hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">
                        <span class="font-mono text-xs text-body">{{ mb_strtoupper($start->format('D g:i A')) }}</span>
                        {{ $fill->event->name }}
                    </a>
                    <div role="img" aria-label="{{ __('terms.admin_home.bar_label', ['filled' => $fill->filled, 'total' => $fill->total]) }}" class="flex h-2 gap-[3px]">
                        @for ($i = 0; $i < $fill->filled; $i++)<span class="flex-1 rounded-[1px] bg-primary-dark dark:bg-primary"></span>@endfor
                        @for ($i = 0; $i < $fill->cover; $i++)<span class="flex-1 rounded-[1px] bg-live-dot/40"></span>@endfor
                        @for ($i = 0; $i < $emptyBars; $i++)<span class="flex-1 rounded-[1px] bg-border"></span>@endfor
                    </div>
                    <span class="text-right font-mono text-xs {{ $fill->cover > 0 ? 'font-semibold text-live' : ($fill->empty > 0 ? 'text-body' : 'text-primary-dark dark:text-primary') }}">{{ $fill->cover > 0 ? __('terms.admin_home.cover_flag') : $fill->filled.'/'.$fill->total }}</span>
                </li>
            @endforeach
        </ul>
        @if ($rest > 0)
            <a href="{{ $links['board'] }}" class="inline-flex min-h-11 items-center text-[0.8125rem] text-body underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('terms.admin_home.more_services', ['count' => $rest]) }}</a>
        @endif
    @endif

    <a href="{{ $links['board'] }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark lg:hidden dark:text-primary">{{ __('terms.admin_home.open_week_board') }}</a>
</section>
