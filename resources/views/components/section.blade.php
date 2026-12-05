@props([
    // Anchor id. Also drives aria-labelledby ("{id}-title") that section-heading uses for its h2.
    'id' => null,
    // light: page background (#EEF2F7 / #0B1120). surface: alternate band (#F8FAFC / #0F172A); cards inside are bg-surface. console: dark band (both themes).
    'tone' => 'light',
])

@php
    $toneClasses = match ($tone) {
        'surface' => 'bg-section text-text',
        'console' => 'bg-console text-white',
        default => 'bg-background text-text',
    };
@endphp

<section
    @if (filled($id))
        id="{{ $id }}"
        aria-labelledby="{{ $id }}-title"
    @endif
    {{ $attributes->class(['relative py-24 lg:py-32', $toneClasses]) }}
>
    {{-- Same gutter as the navbar and footer: 20px on phones, 24px from sm, 32px from lg. --}}
    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
        {{ $slot }}
    </div>
</section>
