@props(['channel' => null])
@php
$ministry = config('ministry.name').' – '.config('ministry.subheader');
@endphp
<x-mail::layout :title="$ministry">
<x-slot:header>
<x-mail::header :url="config('app.url')" :channel="$channel" />
</x-slot:header>

{!! $slot !!}

<x-slot:footer>
<x-mail::footer>
{{ $ministry }}

@isset($subcopy)
{!! $subcopy !!}
@endisset
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
