@props(['channel' => null])
@php
$ministry = config('ministry.name').' – '.config('ministry.subheader');
@endphp
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')" :channel="$channel">
{{ $ministry }}
</x-mail::header>
</x-slot:header>

{{ $slot }}

<x-slot:footer>
<x-mail::footer>
{{ $ministry }}
{{ config('app.url') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
