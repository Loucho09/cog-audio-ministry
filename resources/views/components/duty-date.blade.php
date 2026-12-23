{{-- The date at the start of a row: month, day, weekday. For the eye only: the row says the same date in words. $at = Carbon in the app timezone. --}}
@props(['at'])
<time datetime="{{ $at->toIso8601String() }}" class="mh-dateblock" aria-hidden="true"><span>{{ $at->format('M') }}</span><b>{{ $at->format('j') }}</b><span>{{ $at->format('D') }}</span></time>
