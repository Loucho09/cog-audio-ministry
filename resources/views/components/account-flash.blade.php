{{-- A message after a save on an account page: icon and words, read out by screen readers. error = something went wrong.
     Look: .mh-flash in resources/css/member-home.css (only inside .mh). --}}
@props(['error' => false])
<div role="{{ $error ? 'alert' : 'status' }}" {{ $attributes->class(['mh-flash', 'mh-flash-error' => $error]) }}>{{ svg($error ? 'heroicon-o-exclamation-circle' : 'heroicon-o-check', '', ['aria-hidden' => 'true']) }}<div>{{ $slot }}</div></div>
