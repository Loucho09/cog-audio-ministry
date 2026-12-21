{{-- One rotary knob of the mixer simulator. $leaf = path under the selected channel (data-ctl starts as ch1.<leaf>,
     ui.js rewrites it on SELECT); or $ctl for a fixed path. $label = visible short label, $name = spoken name. --}}
<div class="mx-knob" role="slider" tabindex="0" data-kind="knob"
    data-ctl="{{ $ctl ?? 'ch1.'.$leaf }}" @isset($leaf) data-leaf="{{ $leaf }}" @endisset
    aria-label="{{ $name ?? $label }}">
    <svg viewBox="0 0 40 40" aria-hidden="true">
        <circle class="mx-knob-track" cx="20" cy="20" r="15" pathLength="100" />
        <circle class="mx-knob-arc" cx="20" cy="20" r="15" pathLength="100" />
        <circle class="mx-knob-cap" cx="20" cy="20" r="10.5" />
        <line class="mx-knob-ptr" x1="20" y1="20" x2="20" y2="11" />
    </svg>
    <span class="mx-knob-label">{{ $label }}</span>
    <span class="mx-knob-val" data-val aria-hidden="true"></span>
</div>
