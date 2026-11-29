{{-- The hero's CSS mixing console (specs: brain/Features/hero-css-console.md, brain/Features/homepage-full-improvement.md).
     The look is decorative, but every channel strip is a button: a tap (touch) or hover/focus (desktop) opens one small
     card with the channel's role and a LEARN THIS ROLE link (it dispatches join:open with the role). The card is a popover
     (top layer), filled by resources/js/home/hero-console.js. Meters, faders, knob arcs and pointers are set here as CSS
     variables (--lv meter, --f fader, --arc knob arc, --r knob pointer) and then moved by the JS.
     Channels: a window centred on PASTOR. The widest window (20) is rendered; data-tier hides the extras per breakpoint
     (phone 6, tablet 12, 1024px 18, 1280px and up 20). Colours are the hw-* tokens in app.css (light silver, dark black
     anodized). PLAYBK is muted (red key). Only the hero console uses these. --}}
@props(['label' => null])

@php
    $names = ['TB', 'CLICK', 'AMB L', 'AMB R', 'PERC', 'OH L', 'OH R', 'TOM', 'HAT', 'KICK', 'SNARE', 'BASS', 'AG', 'KEYS', 'PASTOR', 'WL 1', 'WL 2', 'CHOIR', 'PLAYBK', 'STREAM', 'HOST', 'EG', 'PAD', 'FX 1', 'FX 2'];
    // Channel index -> the first breakpoint tier that shows it: 0 phone (6, 14..19: PASTOR, WL 1, WL 2, CHOIR, PLAYBK, STREAM), 1 tablet (12, 8..19),
    // 2 from 1024px (18, 3..20), 3 from 1280px (20, 2..21). PASTOR (14) is in every window.
    $tier = fn (int $j): int => match (true) {
        $j >= 14 && $j <= 19 => 0,
        $j >= 8 && $j <= 19 => 1,
        $j >= 3 && $j <= 20 => 2,
        default => 3,
    };
    $scale = ['+10', '5', '0', '-5', '-10', '-20', '-40', '∞'];
    // LEARN THIS ROLE help per strip: [role key for join:open, the source, who handles it]. Generic audio roles only.
    $help = [
        'AMB L' => ['recording', 'Room mic, left', 'captured for the recording mix'],
        'AMB R' => ['recording', 'Room mic, right', 'captured for the recording mix'],
        'PERC' => ['sound', 'Percussion mic', 'patched by the stage crew, mixed by the FOH engineer'],
        'OH L' => ['sound', 'Overhead mic, left', 'patched by the stage crew, mixed by the FOH engineer'],
        'OH R' => ['sound', 'Overhead mic, right', 'patched by the stage crew, mixed by the FOH engineer'],
        'TOM' => ['sound', 'Tom mic', 'patched by the stage crew, mixed by the FOH engineer'],
        'HAT' => ['sound', 'Hi-hat mic', 'patched by the stage crew, mixed by the FOH engineer'],
        'KICK' => ['sound', 'Kick drum mic', 'patched by the stage crew, mixed by the FOH engineer'],
        'SNARE' => ['sound', 'Snare mic', 'patched by the stage crew, mixed by the FOH engineer'],
        'BASS' => ['sound', 'Bass DI', 'patched by the stage crew, mixed by the FOH engineer'],
        'AG' => ['sound', 'Acoustic guitar', 'patched by the stage crew, monitors where needed'],
        'KEYS' => ['sound', 'Keyboard feed', 'patched by the stage crew, mixed by the FOH engineer'],
        'PASTOR' => ['sound', 'Pulpit mic', 'handled by the FOH engineer, monitors where needed'],
        'WL 1' => ['sound', 'Wireless mic 1', 'handled by the FOH engineer, monitors where needed'],
        'WL 2' => ['sound', 'Wireless mic 2', 'handled by the FOH engineer, monitors where needed'],
        'CHOIR' => ['sound', 'Choir mics', 'mixed by the FOH engineer, monitors for the leads'],
        'PLAYBK' => ['sound', 'Playback feed', 'muted here, brought in by the FOH engineer when needed'],
        'STREAM' => ['livestream', 'Livestream feed', 'handled by the livestream operator'],
        'HOST' => ['sound', 'Host mic', 'handled by the FOH engineer, monitors where needed'],
        'EG' => ['sound', 'Electric guitar', 'patched by the stage crew, mixed by the FOH engineer'],
    ];
@endphp

<div data-hero-console role="group" aria-label="Mixing console" class="hero-console">
    <div class="hc-stage">
        <div class="hc-plane">
            <div class="hc-scr">
                <span class="hc-scr-white">SCENE 03</span>
                <span data-hero-screen>{{ $label ? $label.' SERVICE' : 'SUNDAY SERVICE' }}</span>
                <span class="hc-onair"><span class="hc-led" aria-hidden="true">&#9679;</span> ON AIR</span>
                <span class="hc-scr-out">MAIN L/R&nbsp; &minus;6&nbsp;dB</span>
            </div>

            @foreach (range(2, 21) as $j)
                @php
                    $name = $names[$j];
                    $pastor = $name === 'PASTOR';
                    $muted = $name === 'PLAYBK';
                    $level = $muted ? 0 : ($pastor ? 0.72 : 0.38 + (($j * 37) % 30) / 100);
                    $fader = $pastor ? 0.22 : 0.4 + (($j * 53) % 150) / 150 * 0.45;
                    [$role, $line, $note] = $help[$name];
                    $num = str_pad((string) ($j + 1), 2, '0', STR_PAD_LEFT);
                    $arcA = number_format(0.35 + (($j * 29) % 50) / 100, 2, '.', '');
                    $arcB = number_format(0.3 + (($j * 41) % 55) / 100, 2, '.', '');
                @endphp
                <div data-ch data-tier="{{ $tier($j) }}" style="--ci:{{ abs($j - 14) }}" @if ($pastor) data-pastor @endif @if ($muted) data-muted @endif class="hc-ch{{ $pastor ? ' is-sel' : '' }}{{ $muted ? ' is-mu' : '' }}">
                    {{-- The decorative face of the strip. Hidden from assistive tech: the button below carries the name. --}}
                    <span aria-hidden="true" class="hc-face">
                        <span class="hc-num">{{ $num }}</span>
                        <span class="hc-ss">{{ $name }}</span>
                        <span class="hc-kn" style="--r:{{ ($j * 31) % 360 }}deg;--arc:{{ $arcA }}"></span>
                        <span class="hc-kn" style="--r:{{ -($j * 23) % 360 }}deg;--arc:{{ $arcB }}"></span>
                        <span class="hc-btns"><span class="hc-mute">MUTE</span><span class="hc-solo">SOLO</span></span>
                        <span class="hc-rail">
                            <span class="hc-scl">
                                @foreach ($scale as $mark)
                                    <span>{{ $mark }}</span>
                                @endforeach
                            </span>
                            <span data-met class="hc-met" style="--lv:{{ $level }}"><span class="hc-glow"></span><span class="hc-cells"><span class="hc-lvl"><span class="hc-grad"></span></span></span></span>
                            <span class="hc-slot"><span data-cap class="hc-cap" style="--f:{{ round($fader, 3) }}"></span></span>
                        </span>
                    </span>
                    <button
                        type="button"
                        class="hc-hit"
                        data-hc-btn
                        aria-expanded="false"
                        aria-controls="hc-card"
                        aria-label="CH {{ $num }} {{ $name }}"
                        data-ch-num="{{ $num }}"
                        data-ch-name="{{ $name }}"
                        data-ch-line="{{ $line }}"
                        data-ch-note="{{ $note }}"
                        data-role="{{ $role }}"
                    ></button>
                </div>
            @endforeach
        </div>
    </div>

    {{-- The channel card (one for the whole console). A popover: it sits in the top layer, above the hero copy. --}}
    <div id="hc-card" popover="manual" hidden role="group" aria-labelledby="hc-card-ch" class="hc-card" data-hc-card>
        <p id="hc-card-ch" class="hc-card-ch" data-card-ch></p>
        <p class="hc-card-line" data-card-line></p>
        <p class="hc-card-note" data-card-note></p>
        <a href="#join" class="hc-card-link" data-card-link>LEARN THIS ROLE <span aria-hidden="true">&rarr;</span></a>
    </div>
</div>
