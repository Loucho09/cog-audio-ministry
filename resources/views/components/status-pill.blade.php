{{--
    Status pill: icon + word + tone colour. Status is never shown by colour alone.
    Tones: done | needs-you | waiting | info. The default word comes from lang/en/terms.php (terms.tone.*); pass label to override.
    sizes: md (default) | sm. Unknown tone or size throws InvalidArgumentException (fails loudly).
    Icon is decorative (aria-hidden); the word is the accessible name.
    Never on the homepage: needs-you uses the accent red, which is for app pages only (CLAUDE.md).
--}}
@props(['tone' => null, 'label' => null, 'size' => 'md'])

@php
    // Tone => CSS class. Written out in full so Tailwind keeps them in the build: a built-up name
    // like "tone-{$tone}" is never seen by the content scan and the @layer rule gets purged.
    $toneClasses = [
        'done' => 'tone-done',
        'needs-you' => 'tone-needs-you',
        'waiting' => 'tone-waiting',
        'info' => 'tone-info',
    ];

    // Tone => Tabler icon name (must exist in components/tabler-icon.blade.php).
    $icons = [
        'done' => 'circle-check',
        'needs-you' => 'alert-circle',
        'waiting' => 'clock',
        'info' => 'info-circle',
    ];

    if (! is_string($tone) || ! array_key_exists($tone, $icons)) {
        throw new \InvalidArgumentException('Unknown status pill tone ['.(is_scalar($tone) ? $tone : gettype($tone)).']. Use one of: '.implode(', ', array_keys($icons)).'.');
    }

    $word = filled($label) ? $label : __('terms.tone.'.str_replace('-', '_', $tone));

    $sizes = [
        'md' => ['px-2.5 py-1', 'h-4 w-4'],
        'sm' => ['px-2 py-0.5', 'h-3.5 w-3.5'],
    ];
    if (! is_string($size) || ! array_key_exists($size, $sizes)) {
        throw new \InvalidArgumentException('Unknown status pill size ['.(is_scalar($size) ? $size : gettype($size)).']. Use one of: '.implode(', ', array_keys($sizes)).'.');
    }

    [$padding, $iconSize] = $sizes[$size];
@endphp

<span {{ $attributes->merge(['class' => "tone-base {$toneClasses[$tone]} inline-flex items-center gap-1.5 {$padding}"]) }}>
    <x-tabler-icon :name="$icons[$tone]" :class="$iconSize.' shrink-0'" />
    {{ $word }}
</span>
