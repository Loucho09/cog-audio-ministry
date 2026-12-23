{{-- Services: seven days as columns of light (scene shape 5). Weekly times come from the main branch's services table.
     next-service.js (shared with the old homepage) marks the next / live time and keeps the big card right every minute:
     it reads [data-day][data-time] inside #services and the [data-next-card] / [data-nc-*] hooks. --}}
@props(['n' => '04', 'branch' => null, 'schedule' => ['soon' => collect(), 'later' => collect(), 'weekly' => collect()]])

@php
    $weekly = $schedule['weekly'];
    $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $directionsUrl = \App\Support\Directions::url();
    $watchUrl = config('ministry.livestream_url');

    // One row per weekly line (day + service name); one slot per start time inside it.
    $lines = $weekly->map(function (array $line) use ($dayNames) {
        $dow = array_search($line['day'], $dayNames, true);

        return [
            'day' => $line['day'],
            'short' => substr($line['day'], 0, 3),
            'name' => $line['name'],
            'note' => $line['note'] ?? null,
            'slots' => collect($line['times'])->map(fn (string $time, int $i) => [
                'dow' => $dow,
                'day' => $line['day'],
                'time' => $time,
                'time24' => \Carbon\CarbonImmutable::parse($time)->format('H:i'),
                'name' => $line['name'],
                'url' => $line['calendar_urls'][$i] ?? null,
                'window' => $line['windows'][$i] ?? [],
                'note' => collect($line['notes'] ?? [])->firstWhere('time', $time)['note'] ?? null,
            ])->values(),
        ];
    })->sortBy(fn (array $l) => sprintf('%d-%s', $l['slots']->first()['dow'] ?? 9, $l['slots']->first()['time24'] ?? ''))->values();

    $allSlots = $lines->flatMap(fn (array $l) => $l['slots']);

    // First paint of the big card (server side). next-service.js refreshes it in the browser.
    $nextOccurrence = \App\Support\ServiceSchedule::nextOccurrence($weekly, now()->toImmutable());
    $nextSlot = $nextOccurrence
        ? $allSlots->first(fn (array $s) => strtoupper(substr($s['day'], 0, 3)).' '.$s['time'] === $nextOccurrence['label'])
        : null;
    $isLive = (bool) ($nextOccurrence['live'] ?? false);

    $slotAttrs = fn (array $s) => 'data-day="'.$s['dow'].'" data-time="'.$s['time24'].'" data-name="'.e($s['name']).'" data-day-name="'.e($s['day']).'" data-clock="'.e($s['time']).'" data-ics="'.e((string) $s['url']).'" data-from="'.e($s['window']['from'] ?? '').'" data-until="'.e($s['window']['until'] ?? '').'"';
@endphp

<x-immersive.chapter id="services" name="Services" shape="5" align="right" :wide="true" labelledby="services-title" data-live-minutes="{{ \App\Support\ServiceSchedule::LIVE_MINUTES }}">
    <span class="imm-k imm-mono">{{ $n }} &middot; Services</span>
    <h2 id="services-title">When we gather.</h2>

    @if ($allSlots->isEmpty())
        <p>Service times will be posted soon.</p>
    @else
        <div class="imm-svc">
            @if ($nextSlot)
                <article class="imm-next" data-next-card data-state="{{ $isLive ? 'live' : 'next' }}" data-watch-url="{{ $watchUrl }}" aria-labelledby="next-card-title">
                    <span class="imm-live imm-mono"><span class="imm-dot" aria-hidden="true"></span><span id="next-card-title" data-nc-badge>{{ $isLive ? 'Live now' : 'Next service' }}</span></span>
                    <b data-nc-time>{{ $nextSlot['time'] }}</b>
                    <p><span data-nc-day>{{ $nextSlot['day'] }}{{ $nextOccurrence['date'] ? ', '.$nextOccurrence['date'] : '' }}</span> &middot; <span data-nc-name>{{ $nextSlot['name'] }}</span></p>
                    <p class="imm-mono" style="font-size: 11px">Manila time{{ $branch ? ' · '.$branch->name : '' }}</p>
                    <div>
                        <a data-nc-watch href="{{ $watchUrl }}" target="_blank" rel="noopener noreferrer" class="imm-mono" @if (! $isLive || ! $watchUrl) hidden @endif>Watch live &rarr;<span class="sr-only"> (opens in a new tab)</span></a>
                        @if ($nextSlot['url'])
                            <a data-nc-ics href="{{ $nextSlot['url'] }}" class="imm-mono">+ Add to calendar<span class="sr-only">: {{ $nextSlot['day'] }} {{ $nextSlot['time'] }} {{ $nextSlot['name'] }}</span></a>
                        @endif
                    </div>
                </article>
            @endif

            <div>
                <ul class="imm-wk" aria-label="Weekly schedule (Manila time)">
                    @foreach ($lines as $line)
                        <li>
                            <span class="imm-mono"><span aria-hidden="true">{{ $line['short'] }}</span><span class="sr-only">{{ $line['day'] }}</span></span>
                            <div>
                                <b>{{ $line['name'] }}</b>
                                @if ($line['note'])
                                    <span class="imm-mono" style="display: block; font-size: 11px">{{ $line['note'] }}</span>
                                @endif
                            </div>
                            <span class="imm-times">
                                {{-- Each time is its own add-to-calendar link (.ics); next-service.js marks it next / live / past. --}}
                                @foreach ($line['slots'] as $slot)
                                    @if ($slot['url'])
                                        <a href="{{ $slot['url'] }}" {!! $slotAttrs($slot) !!} aria-label="Add to calendar: {{ $slot['name'] }}, {{ $slot['day'] }} {{ $slot['time'] }}{{ $slot['note'] ? ' ('.$slot['note'].')' : '' }}">{{ $slot['time'] }}</a>
                                    @else
                                        <span {!! $slotAttrs($slot) !!}>{{ $slot['time'] }}@if ($slot['note'])<span class="sr-only"> ({{ $slot['note'] }})</span>@endif</span>
                                    @endif
                                @endforeach
                            </span>
                        </li>
                    @endforeach
                </ul>
                @if ($directionsUrl)
                    <p class="imm-svc-foot"><a href="{{ $directionsUrl }}" target="_blank" rel="noopener noreferrer">Get directions<span class="sr-only"> (opens Google Maps)</span></a></p>
                @endif
            </div>
        </div>
    @endif
</x-immersive.chapter>
