@props(['nav'])
{{-- The admin shell for admin Blade pages (x-admin-layout: /dashboard for admins, /roster): the one admin navigation (x-admin-nav, the same
     component Filament renders on every panel page) around one content column. $nav = App\Services\AdminHome::nav() (branch, current item,
     To do count). The content clears the 64px rail (640+) and keeps bottom padding on phones so the tabs never cover it. --}}
<x-admin-nav :branch="$nav['branch'] ?? null" :current="$nav['current'] ?? null" :todo-count="$nav['todoCount'] ?? null" />

<div data-admin-shell class="min-h-[calc(100dvh-4rem)] bg-background text-body">
    <div {{ $attributes->merge(['class' => 'mx-auto min-w-0 max-w-[90rem] px-4 pb-[calc(6.5rem+env(safe-area-inset-bottom))] pt-3 sm:pb-12 sm:pl-[5.25rem] sm:pr-6 sm:pt-4 lg:pr-8']) }}>
        {{ $slot }}
    </div>
</div>
