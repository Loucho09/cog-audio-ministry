{{-- Flat card: 1px hairline border, no shadow. Hover only changes the border colour. (Homepage default; output unchanged.)
     look="app": V14 card for member/admin pages (rounded-card, soft shadow). interactive: desktop-only hover lift (.app-lift). --}}
@props([
    'look' => null,
    'interactive' => false,
])
@if ($look === 'app')
<div data-card="app" {{ $attributes->class(['flex h-full flex-col rounded-card border border-border bg-surface p-5 shadow-card sm:p-6', 'app-lift' => $interactive]) }}>
    {{ $slot }}
</div>
@else
<div {{ $attributes->class(['flex h-full flex-col rounded-console border border-border bg-surface p-6 transition-colors hover:border-primary/40 lg:p-8']) }}>
    {{ $slot }}
</div>
@endif
