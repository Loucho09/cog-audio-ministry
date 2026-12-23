@props([
    // Browser tab title, and the h1 unless heading is set.
    'title',
    'heading' => null,
    'sub' => null,
    // Big number beside the title, only where it is a true count. numberLabel = the same in words, for screen readers.
    'number' => null,
    'numberLabel' => null,
])
{{-- A signed-in account page that is not the home (accounts Platinum S7): alerts, profile, settings, scan gear, one gear item. Same menu, title,
     cards and buttons as the member home and the admin Overview. Slot = cards (.ov-card); "actions" slot = buttons beside the title.
     Look: admin-head.css, admin-overview.css, member-home.css, then account-pages.css for what only these pages have. --}}
@push('head')
    @vite(['resources/css/member-home.css', 'resources/css/account-pages.css'])
@endpush

<x-app-layout :title="$title">
    <div class="ov mh ac">
        <header data-enter class="cog-head">
            <div class="cog-head-main">
                @if ($number !== null)
                    <x-admin-number :value="$number" :label="$numberLabel" />
                @endif
                <h1 class="cog-head-title">{{ $heading ?? $title }}</h1>
                @if (filled($sub))
                    <p class="cog-head-sub">{{ $sub }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="cog-head-actions">{{ $actions }}</div>
            @endisset
        </header>

        {{ $slot }}
    </div>
</x-app-layout>
