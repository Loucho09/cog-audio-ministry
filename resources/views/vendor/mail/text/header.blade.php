@props(['url', 'channel' => null])
{{ $slot }}
@if ($channel)
{{ $channel }}
@endif
