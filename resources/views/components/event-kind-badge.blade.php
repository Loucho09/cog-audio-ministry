{{--
    Small kind badge next to an event name: "Special service" (outlined blue) or "Ministry event · Youth" (soft blue fill).
    Regular services have no badge (Event::kindLabel() is null), so nothing renders.
--}}
@props(['event'])

@php
    $label = $event->kindLabel();
    $look = $event->kind === \App\Enums\EventKind::Ministry
        ? 'border-transparent bg-primary/10 text-primary-dark dark:bg-primary/20 dark:text-primary'
        : 'border-primary text-primary-dark dark:text-primary';
@endphp

@if (filled($label))
    <span data-kind-badge="{{ $event->kind->value }}" {{ $attributes->merge(['class' => 'inline-flex max-w-full items-center rounded-full border px-2 py-0.5 text-[0.6875rem] font-semibold leading-tight '.$look]) }}>{{ $label }}</span>
@endif
