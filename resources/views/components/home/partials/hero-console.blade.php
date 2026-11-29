{{-- The hero's CSS mixing console (spec: brain/Features/hero-css-console.md). Decorative, aria-hidden, server-rendered:
     it reads without JS. Perspective tilt, camera drift and the top fade are CSS (app.css, .hc-*); meters and faders
     move from resources/js/home/hero-console.js (static levels here: --lv meter level, --f fader position).
     Channels: a window centred on PASTOR. The widest window (20) is rendered; data-tier hides the extras per
     breakpoint (phone 8, tablet 12, 1024px 18, 1280px and up 20). Colours: signal blue meters with a red peak, red mute
     on PLAYBK (hero exception), PASTOR strip in the primary button blue. No green, no amber. --}}
@props(['label' => null])

@php
    $names = ['TB', 'CLICK', 'AMB L', 'AMB R', 'PERC', 'OH L', 'OH R', 'TOM', 'HAT', 'KICK', 'SNARE', 'BASS', 'AG', 'KEYS', 'PASTOR', 'WL 1', 'WL 2', 'CHOIR', 'PLAYBK', 'STREAM', 'HOST', 'EG', 'PAD', 'FX 1', 'FX 2'];
    // Channel index -> the first breakpoint tier that shows it: 0 phone (8, 10..17), 1 tablet (12, 8..19),
    // 2 from 1024px (18, 3..20), 3 from 1280px (20, 2..21). PASTOR (14) is in every window.
    $tier = fn (int $j): int => match (true) {
        $j >= 10 && $j <= 17 => 0,
        $j >= 8 && $j <= 19 => 1,
        $j >= 3 && $j <= 20 => 2,
        default => 3,
    };
    $scale = ['+10', '5', '0', '-5', '-10', '-20', '-40', '∞'];
@endphp

<div x-ignore data-hero-console aria-hidden="true" class="hero-console">
    <div class="hc-stage">
        <div class="hc-plane">
            <div class="hc-scr">
                <span class="hc-scr-white">SCENE 03</span>
                <span data-hero-screen>{{ $label ? $label.' SERVICE' : 'SUNDAY SERVICE' }}</span>
                <span class="hc-onair"><span class="hc-led">&#9679;</span> ON AIR</span>
                <span class="hc-scr-out">MAIN L/R&nbsp; -6 dB</span>
            </div>

            @foreach (range(2, 21) as $j)
                @php
                    $name = $names[$j];
                    $pastor = $name === 'PASTOR';
                    $muted = $name === 'PLAYBK';
                    $level = $muted ? 0 : ($pastor ? 0.72 : 0.38 + (($j * 37) % 30) / 100);
                    $fader = $pastor ? 0.22 : 0.4 + (($j * 53) % 150) / 150 * 0.45;
                @endphp
                <div data-ch data-tier="{{ $tier($j) }}" @if ($pastor) data-pastor @endif @if ($muted) data-muted @endif class="hc-ch{{ $pastor ? ' is-sel' : '' }}{{ $muted ? ' is-mu' : '' }}">
                    <span class="hc-num">{{ str_pad((string) ($j + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="hc-ss">{{ $name }}</span>
                    <span class="hc-kn" style="transform:rotate({{ ($j * 31) % 360 }}deg)"></span>
                    <span class="hc-kn" style="transform:rotate({{ -($j * 23) % 360 }}deg)"></span>
                    <span class="hc-btns"><span class="hc-mute">MUTE</span><span class="hc-solo">SOLO</span></span>
                    <span class="hc-rail">
                        <span class="hc-scl">
                            @foreach ($scale as $mark)
                                <span>{{ $mark }}</span>
                            @endforeach
                        </span>
                        <span data-met class="hc-met" style="--lv:{{ $level }}"><span class="hc-lvl"><span class="hc-grad"></span></span></span>
                        <span class="hc-slot"><span data-cap class="hc-cap" style="--f:{{ round($fader, 3) }}"></span></span>
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</div>
