{{-- One chapter of the immersive homepage: a full-height section with one frosted panel.
     shape: the 3D shape index the scene morphs to here (resources/js/immersive/scene.js, 0-12).
     align: where the panel sits on wide screens (left, right, center); the scene moves to the other side. --}}
@props([
    'name',
    'shape',
    'align' => 'left',
    'wide' => false,
    'maxWidth' => null,
    'labelledby' => null,
])

<section
    {{ $attributes->class(['imm-ch', 'imm-right' => $align === 'right', 'imm-center' => $align === 'center']) }}
    data-chapter
    data-name="{{ $name }}"
    data-shape="{{ $shape }}"
    @if ($labelledby) aria-labelledby="{{ $labelledby }}" @endif
>
    <div class="imm-card imm-panel {{ $wide ? 'imm-wide' : '' }}" @if ($maxWidth) style="max-width: {{ $maxWidth }}px" @endif>
        {{ $slot }}
    </div>
</section>
