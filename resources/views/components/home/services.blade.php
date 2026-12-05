@props(['branch' => null, 'schedule' => ['soon' => collect(), 'later' => collect(), 'weekly' => collect()]])

@php
    // `later` is intentionally not rendered: the homepage shows only the next 7 days plus the weekly timetable.
    $soon = $schedule['soon'];
    $weekly = $schedule['weekly'];
    $todayName = now()->format('l');
    $directionsUrl = \App\Support\Directions::url();
    $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    // One slot per start time. data-day is 0 (Sunday) to 6, data-time is 24h HH:MM, both read by next-service.js.
    $slots = $weekly->flatMap(function (array $line) use ($dayNames) {
        $day = array_search($line['day'], $dayNames, true);

        return collect($line['times'])->map(fn (string $time, int $i) => [
            'day' => $line['day'],
            'dow' => $day,
            'time' => $time,
            'time24' => \Carbon\CarbonImmutable::parse($time)->format('H:i'),
            'name' => $line['name'],
            'url' => $line['calendar_urls'][$i] ?? null,
            'note' => $line['note'] ?? collect($line['notes'] ?? [])->firstWhere('time', $time)['note'] ?? null,
        ]);
    })->sortBy(fn (array $s) => sprintf('%d-%s', $s['dow'], $s['time24']))->values();

    $weekdaySlots = $slots->filter(fn (array $s) => $s['dow'] !== 0)->values();
    $sundaySlots = $slots->filter(fn (array $s) => $s['dow'] === 0)->values();

    // Big card, first paint (server side). next-service.js keeps it right every minute, in Manila time.
    $nextOccurrence = \App\Support\ServiceSchedule::nextOccurrence($weekly, now()->toImmutable());
    $nextSlot = $nextOccurrence
        ? $slots->first(fn (array $s) => strtoupper(substr($s['day'], 0, 3)).' '.$s['time'] === $nextOccurrence['label'])
        : null;
    $isLive = (bool) ($nextOccurrence['live'] ?? false);
    $watchUrl = config('ministry.livestream_url');

    $slotAttrs = fn (array $s) => 'data-day="'.$s['dow'].'" data-time="'.$s['time24'].'" data-name="'.e($s['name']).'" data-day-name="'.e($s['day']).'" data-clock="'.e($s['time']).'" data-ics="'.e((string) $s['url']).'"';
    $calendarLink = 'inline-flex min-h-11 items-center gap-1.5 rounded-console font-mono text-xs font-medium uppercase tracking-[0.12em] text-primary-dark underline-offset-4 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-signal dark:text-primary';
    $ledClasses = 'js-led items-center gap-2 font-mono text-[11px] font-medium uppercase tracking-[0.12em] text-primary-dark dark:text-signal';
@endphp

{{-- TODO: confirm typical service length --}}
<x-section id="services" data-live-minutes="{{ \App\Support\ServiceSchedule::LIVE_MINUTES }}">
    <div data-fx="fader-heading">
        <x-section-heading
            id="services"
            channel="03"
            eyebrow="Services"
            title="When we gather."
            :description="$branch ? 'At '.$branch->name : null"
            align="split"
        />
    </div>

    @if ($soon->isEmpty() && $weekly->isEmpty())
        <p class="mt-12 max-w-xl text-body lg:mt-16">Service times will be posted soon.</p>
    @else
        {{-- Live / next card: the one thing a visitor needs. WATCH LIVE shows only while a service is on. --}}
        @if ($nextSlot)
            <article
                data-next-card
                data-state="{{ $isLive ? 'live' : 'next' }}"
                data-watch-url="{{ $watchUrl }}"
                aria-labelledby="next-card-title"
                class="group/card mt-12 rounded-console border border-border bg-surface p-6 data-[state=live]:border-live/50 lg:mt-16 lg:p-8"
            >
                <div class="grid gap-8 lg:grid-cols-12 lg:items-center lg:gap-8">
                    <div class="lg:col-span-7">
                        <p class="flex items-center gap-3">
                            <span aria-hidden="true" class="led-dot hidden !bg-live-dot group-data-[state=live]/card:inline-block"></span>
                            <span id="next-card-title" data-nc-badge class="inline-flex items-center rounded-console bg-primary/10 px-2.5 py-1 font-mono text-xs font-medium uppercase tracking-[0.12em] text-primary-dark group-data-[state=live]/card:bg-live-tint group-data-[state=live]/card:text-live dark:text-primary dark:group-data-[state=live]/card:bg-live-tint/40">{{ $isLive ? 'Live now' : 'Next service' }}</span>
                        </p>
                        <p data-nc-time class="mt-5 font-mono text-5xl font-medium tabular-nums tracking-tight text-text sm:text-6xl lg:text-7xl">{{ $nextSlot['time'] }}</p>
                        <p class="mt-3 text-xl text-body"><span data-nc-day>{{ $nextSlot['day'] }}</span> &middot; <span data-nc-name>{{ $nextSlot['name'] }}</span></p>
                        <p class="t-label mt-3 text-muted">Manila time</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 lg:col-span-5 lg:justify-end">
                        <a
                            data-nc-watch
                            href="{{ $watchUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            @if (! $isLive || ! $watchUrl) hidden @endif
                            class="inline-flex min-h-12 items-center justify-center gap-2 rounded-console bg-button px-6 font-mono text-sm font-medium uppercase tracking-[0.12em] text-white transition-colors hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-surface [&[hidden]]:hidden"
                        >Watch live<x-tabler-icon name="arrow-right" class="h-4 w-4" /><span class="sr-only"> (opens in a new tab)</span></a>
                        @if ($nextSlot['url'])
                            <a data-nc-ics href="{{ $nextSlot['url'] }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-console border border-control px-5 font-mono text-sm font-medium uppercase tracking-[0.12em] text-text transition-colors hover:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-signal">
                                <x-tabler-icon name="calendar" class="h-4 w-4" />+ Add to calendar<span class="sr-only">: {{ $nextSlot['day'] }} {{ $nextSlot['time'] }} {{ $nextSlot['name'] }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </article>
        @endif

        <div class="mt-10 grid gap-10 lg:mt-12 lg:grid-cols-12 lg:gap-8">
            {{-- Coming up: server-rendered dates with Today / Tomorrow badges. Works without JS. --}}
            @if ($soon->isNotEmpty())
                <div class="lg:col-span-4">
                    <p class="t-label text-muted">Coming up</p>
                    <ul class="mt-6">
                        @foreach ($soon as $day)
                            @include('components.home.partials.service-day', ['day' => $day, 'badge' => $day['badge']])
                        @endforeach
                    </ul>
                    @if ($directionsUrl)
                        <a href="{{ $directionsUrl }}" target="_blank" rel="noopener noreferrer" class="link-fader mt-6 inline-flex min-h-11 items-center gap-2 text-sm text-primary-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-signal dark:text-primary">
                            <x-tabler-icon name="map-pin" class="h-4 w-4" />
                            Get directions<span class="sr-only"> (opens Google Maps)</span>
                        </a>
                    @endif
                </div>
            @endif

            @if ($slots->isNotEmpty())
                <div class="{{ $soon->isNotEmpty() ? 'lg:col-span-8' : 'lg:col-span-12' }}">
                    <div class="flex items-center justify-between gap-4">
                        <h3 class="t-label text-muted">Weekly schedule</h3>
                        <p class="t-label text-muted">Times in Manila</p>
                    </div>

                    @if ($sundaySlots->isNotEmpty())
                        <div class="mt-6">
                            <p class="t-label text-body">Sunday @if ($todayName === 'Sunday')<span class="sr-only"> (today)</span>@endif</p>
                            {{-- One cell per Sunday start. next-service.js marks each one past, LIVE or NEXT.
                                 Phones: a compact 2-up time grid split by 1px hairlines (an odd last cell spans both columns).
                                 From sm: one row per start, as before. --}}
                            <ul data-sunday-grid class="mt-3 grid grid-cols-2 gap-px overflow-hidden rounded-console border border-border bg-border sm:block sm:divide-y sm:divide-border sm:bg-surface" data-fx="strips">
                                @foreach ($sundaySlots as $slot)
                                    <li
                                        {!! $slotAttrs($slot) !!}
                                        class="flex flex-col gap-1 bg-surface p-4 last:odd:col-span-2 data-[state=live]:bg-live-tint/50 data-[state=next]:bg-primary/5 dark:data-[state=live]:bg-live-tint/20 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-6 sm:px-4 sm:py-3"
                                    >
                                        <p class="font-mono text-xl font-medium tabular-nums tracking-tight sm:w-28 sm:shrink-0">{{ $slot['time'] }}</p>
                                        <p class="min-w-0 text-sm font-medium sm:flex-1 sm:text-base">
                                            {{ $slot['name'] }}
                                            @if ($slot['note'])
                                                <span class="block font-mono text-xs uppercase tracking-[0.12em] text-muted sm:ml-2 sm:inline">{{ $slot['note'] }}</span>
                                            @endif
                                        </p>
                                        <span class="{{ $ledClasses }}"><span aria-hidden="true" class="led-dot"></span><span class="js-led-label"></span></span>
                                        @if ($slot['url'])
                                            <a href="{{ $slot['url'] }}" class="{{ $calendarLink }} self-start sm:self-auto">+ <span class="sm:hidden">Calendar</span><span class="hidden sm:inline">Add to calendar</span><span class="sr-only">: {{ $slot['name'] }} Sunday {{ $slot['time'] }}</span></a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($weekdaySlots->isNotEmpty())
                        <div class="mt-8">
                            <p class="t-label text-body">Weeknights</p>
                            <ul class="mt-3 grid gap-4 sm:grid-cols-2" data-fx="meters">
                                @foreach ($weekdaySlots as $slot)
                                    @php $isToday = $slot['day'] === $todayName; @endphp
                                    <li
                                        {!! $slotAttrs($slot) !!}
                                        class="flex flex-col rounded-console border border-border bg-surface p-5 data-[state=live]:border-live/50 data-[state=next]:border-primary-dark"
                                    >
                                        <p class="t-label text-body">{{ $slot['day'] }}@if ($isToday)<span class="sr-only"> (today)</span>@endif</p>
                                        <p class="mt-2 font-mono text-3xl font-medium tabular-nums tracking-tight">{{ $slot['time'] }}</p>
                                        <p class="mt-1 font-medium">{{ $slot['name'] }}</p>
                                        @if ($slot['note'])
                                            <p class="mt-1 font-mono text-xs uppercase tracking-[0.12em] text-muted">{{ $slot['note'] }}</p>
                                        @endif
                                        <div class="mt-3 flex min-h-6 items-center">
                                            <span class="{{ $ledClasses }}"><span aria-hidden="true" class="led-dot"></span><span class="js-led-label"></span></span>
                                        </div>
                                        @if ($slot['url'])
                                            <a href="{{ $slot['url'] }}" class="{{ $calendarLink }} mt-auto self-start">+ Add to calendar<span class="sr-only">: {{ $slot['name'] }} {{ $slot['day'] }} {{ $slot['time'] }}</span></a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif
</x-section>
