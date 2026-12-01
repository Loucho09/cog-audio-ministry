{{--
    Flat 44px+ button for the simple duty screens (week board, duty card, cover request).
    variant: primary (solid blue) | ghost (1px outline) | danger (accent outline, for "Not this time" style choices).
    href set: renders a link, otherwise a <button> (type="button" unless you pass type="submit").
    Class names are written out in full so Tailwind keeps them (brain/Decisions/tailwind-literal-class-names.md).
--}}
@props(['href' => null, 'variant' => 'ghost'])

@php
    $variants = [
        'primary' => 'border border-primary-dark bg-primary-dark text-white hover:brightness-110',
        'ghost' => 'border border-control bg-transparent text-text hover:border-primary',
        'danger' => 'border border-accent-text/50 bg-transparent text-accent-text hover:border-accent-text',
    ];
    $variantClasses = $variants[$variant] ?? $variants['ghost'];
    $classes = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-console px-4 py-2 text-center text-sm font-semibold leading-tight transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60 '.$variantClasses;
@endphp

@if (filled($href))
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
