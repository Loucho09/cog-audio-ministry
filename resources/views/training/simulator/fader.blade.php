{{-- One 100 mm-style fader of the mixer simulator. $ctl = model path (ch3.fader, main.fader), $name = spoken name.
     Scale marks use the X32 fader law, the same as dbToFader() in resources/js/training/mixer/dsp.js (0.75 = 0 dB). --}}
@php
    $pos = fn (float $db) => $db >= -10 ? ($db + 30) / 40 : ($db >= -30 ? ($db + 50) / 80 : ($db >= -60 ? ($db + 70) / 160 : ($db + 90) / 480));
@endphp
<div class="mx-fader" role="slider" tabindex="0" data-kind="fader" data-ctl="{{ $ctl }}" aria-label="{{ $name }}" aria-orientation="vertical">
    <span class="mx-fader-scale" aria-hidden="true">
        @foreach ([10, 5, 0, -5, -10, -20, -30, -60] as $db)
            <span style="bottom: {{ round($pos($db) * 100, 2) }}%" @class(['is-zero' => $db === 0])>{{ $db > 0 ? '+'.$db : $db }}</span>
        @endforeach
        <span style="bottom: 0%">-&infin;</span>
    </span>
    <span class="mx-fader-track" data-track aria-hidden="true"><span class="mx-fader-cap"></span></span>
</div>
