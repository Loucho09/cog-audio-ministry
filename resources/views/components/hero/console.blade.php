{{-- The controllable hero console (spec: brain/Features/hero-controllable-console.md; prototype console-reference.html).
     The strips are rendered by resources/js/console (16 channels, two layers of 8 below lg, all 16 from lg), loaded after
     the hero paints. This shell holds the plane, the overlays (layer pill, scene readout, speaker, scenes, feedback warning,
     challenge, toast, EQ card) and the aria-live status line. Styles and theme tokens: resources/css/console.css.
     Red, amber and the glows here are the scoped hero exception (brain/Decisions/). --}}
@php
    $scenes = ['WORSHIP', 'MESSAGE', 'PRAYER', 'ALTAR CALL'];
@endphp

<div data-hero-console data-console class="cx" role="group" aria-label="Mixing console: try the faders, knobs, mute, solo and scenes">
    <div aria-hidden="true" class="cx-glow"></div>

    <div class="cx-view">
        <div class="cx-plane" data-cx-plane>
            <div class="cx-bank" data-cx-bank></div>
            <div class="cx-mstwrap" data-cx-master></div>
        </div>
        <div aria-hidden="true" class="cx-vig"></div>
        <div aria-hidden="true" class="cx-spot"></div>
    </div>

    <div class="cx-pill cx-layers" role="group" aria-label="Channel layer" data-role="layer">
        <button type="button" class="cx-lay is-on" data-cx-layer="0" data-role="layer-1" aria-pressed="true">1–8</button>
        <button type="button" class="cx-lay" data-cx-layer="1" data-role="layer-2" aria-pressed="false">9–16</button>
    </div>

    <p class="cx-readout" data-cx-readout data-role="readout" aria-hidden="true">SCENE 01 · WORSHIP</p>

    <button type="button" class="cx-pill cx-spk" data-cx-speaker data-role="speaker" aria-pressed="false" aria-label="Hear the mix: Amazing Grace">
        <svg class="cx-ico cx-ico-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16l13 -8z" /></svg>
        <svg class="cx-ico cx-ico-vol" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 8a5 5 0 0 1 0 8" /><path d="M17.7 5a9 9 0 0 1 0 14" /><path d="M6 15h-2a1 1 0 0 1 -1 -1v-4a1 1 0 0 1 1 -1h2l3.5 -4.5a.8 .8 0 0 1 1.5 .5v14a.8 .8 0 0 1 -1.5 .5l-3.5 -4.5" /></svg>
        <span data-cx-speaker-label>HEAR IT</span>
    </button>

    <div class="cx-scenes" role="group" aria-label="Scenes">
        @foreach ($scenes as $scene)
            <button type="button" class="cx-scn{{ $loop->first ? ' is-on' : '' }}" data-cx-scene="{{ $scene }}" data-role="scene" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $scene }}</button>
        @endforeach
    </div>

    <p class="cx-warn" data-cx-warn data-role="feedback" aria-hidden="true">⚠ FEEDBACK! BRING PASTOR DOWN</p>

    {{-- The challenge pill ("CHALLENGE · Make the pastor clear") is not here: it sits in the hero's CTA row
         (components/home/hero.blade.php, data-cx-challenge), never over the console. --}}

    <a href="#join" class="cx-pop cx-toast" data-cx-toast data-role="toast" hidden>
        <span class="cx-pop-title">That's it, the message is clear.</span>
        <span class="cx-pop-desc">That's what we do every Sunday.</span>
        <span class="cx-pop-link">JOIN US →</span>
    </a>

    <div id="cx-card" class="cx-pop cx-card" data-cx-card data-role="eq-card" role="group" aria-label="Channel EQ" hidden>
        <div class="cx-card-head">
            <div>
                <p class="cx-pop-link" data-cx-card-ch>CH 06 · PASTOR</p>
                <p class="cx-pop-title" data-cx-card-title>Pulpit mic</p>
                <p class="cx-pop-desc" data-cx-card-desc>The message. Handled by the FOH engineer</p>
            </div>
            <button type="button" class="cx-x" data-cx-card-close data-role="eq-close" aria-label="Close">×</button>
        </div>
        <div class="cx-eq" data-cx-eq>
            <svg class="cx-eq-graph" viewBox="0 0 120 50" aria-hidden="true">
                <g class="cx-eq-grid"><line x1="30" y1="0" x2="30" y2="50" /><line x1="60" y1="0" x2="60" y2="50" /><line x1="90" y1="0" x2="90" y2="50" /><line x1="0" y1="12.5" x2="120" y2="12.5" /><line x1="0" y1="37.5" x2="120" y2="37.5" /></g>
                <line class="cx-eq-zero" x1="0" y1="25" x2="120" y2="25" />
                <path class="cx-eq-area" data-cx-eq-area d="M0,25 L120,25 Z" />
                <path class="cx-eq-line" data-cx-eq-line d="M0,25 L120,25" />
                <text x="3" y="47">100</text><text x="55" y="47">1k</text><text x="104" y="47">10k</text>
            </svg>
            <div class="cx-bands">
                @foreach (['LOW', 'MID', 'HIGH'] as $b => $band)
                    <div class="cx-band">
                        <div class="cx-knob cx-knob-eq" data-cx-band="{{ $b }}" data-band="{{ strtolower($band) }}" data-role="eq-{{ strtolower($band) }}" role="slider" tabindex="0" aria-label="{{ $band }} EQ" aria-valuemin="0" aria-valuemax="100"><i></i></div>
                        <span>{{ $band }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <a href="#join" class="cx-pop-link cx-learn" data-cx-learn data-role="sound">LEARN THIS ROLE →</a>
    </div>

    <div aria-hidden="true" class="cx-fade"></div>

    <p class="cx-status" data-cx-status data-role="status" role="status" aria-live="polite"></p>
</div>
