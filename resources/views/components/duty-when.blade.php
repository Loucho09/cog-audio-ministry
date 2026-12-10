{{-- The big date of a duty: date, blue time, how far away, event, role, arrive time, branch. $duty with event.branch and dutyRole loaded. --}}
@props(['duty'])
@php
    $event = $duty->event;
    $start = $event->starts_at->copy()->timezone(config('app.timezone'));
    $arrive = $start->copy()->subMinutes((int) config('ministry.duty_arrive_minutes_before', 30));
@endphp
<time datetime="{{ $event->starts_at->toIso8601String() }}" class="mh-when">
    <span class="mh-when-date">{{ $start->format('D, M j') }}</span>
    <span class="mh-when-time">{{ $start->format('g:i A') }}</span>
</time>
<p class="mh-when-what">{{ $event->name }} · {{ $duty->dutyRole->name }}</p>
<x-event-kind-badge :event="$event" class="self-start" />
<p class="ov-note">{{ ucfirst(\App\Support\DutyDay::away($event->starts_at)) }} · {{ __('terms.duty_card.arrive', ['time' => $arrive->format('g:i A')]) }} · {{ $event->branch->name }}</p>
