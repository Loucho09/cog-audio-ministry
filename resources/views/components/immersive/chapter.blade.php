{{-- One chapter of the immersive homepage: a full-height section with one frosted panel.
     shape: the 3D shape index the scene morphs to here (resources/js/immersive/scene.js, 0-12).
     align: where the panel sits on wide screens (left, right, center); the scene moves to the other side.
     variant: panel (frosted card) or open (no surface, only a soft backing behind the text). --}}
@props([
    'name',
    'shape',
    'align' => 'left',
    'wide' => false,
    'maxWidth' => null,
    'labelledby' => null,
    'variant' => 'panel',
])

<section
    {{ $attributes->class(['imm-ch', 'imm-open' => $variant === 'open', 'imm-right' => $align === 'right', 'imm-center' => $align === 'center']) }}
    data-chapter
    data-name="{{ $name }}"
    data-shape="{{ $shape }}"
    data-variant="{{ $variant }}"
    @if ($labelledby) aria-labelledby="{{ $labelledby }}" @endif
>
    <div class="imm-card {{ $variant === 'open' ? '' : 'imm-panel' }} {{ $wide ? 'imm-wide' : '' }}" @if ($maxWidth) style="max-width: {{ $maxWidth }}px" @endif>
        {{ $slot }}
    </div>
</section>
