{{-- The mixer simulator itself (shared by training/simulator and training/guide). Needs $channels (TrainingController::channels()).
     Every control carries data-ctl="<model path>" (resources/js/training/mixer/model.js), so the guided mode can find it.
     Controls in the selected-channel panel carry data-leaf: ui.js rewrites their data-ctl to ch<N>.<leaf> on SELECT. --}}
@php
    $s = 'training.simulator.';
    $bands = __($s.'bands');
@endphp

<div class="mx" data-mixer data-channels="{{ $channels->toJson() }}"
    data-msg-selected="{{ __($s.'selected') }}" data-msg-reset="{{ __($s.'reset_done') }}"
    data-msg-sound-on="{{ __($s.'sound_on') }}" data-msg-sound-off="{{ __($s.'sound_off') }}"
    data-msg-paused="{{ __($s.'paused') }}" data-msg-running="{{ __($s.'running') }}"
    data-msg-ring-on="{{ __($s.'ring_on') }}" data-msg-ring-off="{{ __($s.'ring_off') }}"
    data-label-open="{{ __($s.'open') }}" data-label-closed="{{ __($s.'closed') }}"
    data-label-pre="{{ __($s.'pre') }}" data-label-post="{{ __($s.'post') }}">

    <div class="mx-bar">
        <p class="mx-sim"><span class="mx-led is-on" aria-hidden="true"></span>{{ __($s.'simulated') }}</p>
        <div class="mx-bar-actions">
            <button type="button" class="mx-btn" data-mx-sound aria-pressed="false" data-start="{{ __($s.'sound_start') }}" data-stop="{{ __($s.'sound_stop') }}">{{ __($s.'sound_start') }}</button>
            <button type="button" class="mx-btn" data-mx-pause aria-pressed="false" data-pause="{{ __($s.'pause') }}" data-run="{{ __($s.'run') }}">{{ __($s.'pause') }}</button>
            <button type="button" class="mx-btn" data-mx-reset>{{ __($s.'reset') }}</button>
        </div>
        <p class="mx-note" data-mx-sound-note>{{ __($s.'sound_note') }}</p>
        <p class="mx-note" data-mx-no-audio hidden>{{ __($s.'no_audio') }}</p>
        <p class="mx-note" data-mx-reduced hidden>{{ __($s.'reduced') }}</p>
        <p class="sr-only" data-mx-status aria-live="polite"></p>

        @if ($song ?? false)
            {{-- Free play only (training/simulator). The file is played in the browser (ui.js) and never uploaded: no form, no name. --}}
            @php
                $ss = $s.'song.';
                $songCh = ($channels->search(fn ($ch) => $ch['source'] === 'playback') ?: 0) + 1;
            @endphp
            <section class="mx-song mx-usb" aria-labelledby="mx-song-title" data-mx-song
                @foreach (['ready', 'checking', 'playing', 'paused', 'stopped', 'stopped_sound', 'ended', 'too_big', 'not_audio', 'too_long', 'bad_file', 'locked', 'denied',
                    'church_loading', 'church_loading_one', 'church_ready', 'church_playing', 'church_failed', 'church_too_big'] as $key)
                    data-msg-{{ str_replace('_', '-', $key) }}="{{ __($ss.$key) }}"
                @endforeach>
                {{-- Styled as a desk's USB playback module: port + screen on the left, source, routing and transport keys on the right. --}}
                <div class="mx-usb-face">
                    <div class="mx-usb-head">
                        <span class="mx-usb-port" aria-hidden="true"></span>
                        <h2 class="mx-song-title" id="mx-song-title">{{ __($ss.'title') }}</h2>
                        <span class="mx-usb-tag" aria-hidden="true">{{ __($ss.'usb') }}</span>
                    </div>
                    <div class="mx-usb-lcd">
                        <span class="mx-song-name" data-mx-song-name>{{ __($ss.'none') }}</span>
                        <p class="mx-usb-status" data-mx-song-status role="status" aria-live="polite">{{ __($ss.'hint') }}</p>
                    </div>
                    <p class="mx-note">{{ __($ss.'note') }}</p>
                </div>
                <div class="mx-usb-ctl">
                    <div class="mx-song-row">
                        <input type="file" accept="audio/*" hidden data-mx-song-file>
                        <button type="button" class="mx-btn" data-mx-song-pick>{{ __($ss.'pick') }}</button>
                        {{-- iPhone app only: ui.js shows it when the app offers its music list (ios/COGAudio/Music). --}}
                        <button type="button" class="mx-btn" data-mx-song-music hidden>{{ __($ss.'music') }}</button>
                    </div>
                    {{-- Church songs (brain/Features/practice-songs.md): added by admins, listed by ui.js from the JSON route; hidden while the list is empty. --}}
                    <div class="mx-song-row" data-mx-church hidden data-url="{{ route('training.simulator.songs') }}"
                        data-keys="{{ json_encode(array_keys(config('training.simulator_channels'))) }}">
                        <label class="mx-k" for="mx-church-song">{{ __($ss.'church') }}</label>
                        <select class="mx-select" id="mx-church-song" data-mx-church-select>
                            <option value="">{{ __($ss.'church_choose') }}</option>
                        </select>
                        <button type="button" class="mx-btn" data-mx-church-load>{{ __($ss.'church_load') }}</button>
                    </div>
                    <p class="mx-note" data-mx-song-where>{{ __($ss.'where') }}</p>
                    @if ($shareAgain ?? false)
                        {{-- A song shared to the app reached the server (routes/app.php) because the service worker was not ready yet. --}}
                        <p class="mx-note" data-mx-song-share-again>{{ __($ss.'share_again') }}</p>
                    @endif
                    {{-- Routing: the USB output feeds one channel strip. --}}
                    <div class="mx-song-row mx-usb-route">
                        <span class="mx-usb-out" aria-hidden="true">{{ __($ss.'usb') }} &rarr;</span>
                        <label class="mx-k" for="mx-song-ch">{{ __($ss.'channel') }}</label>
                        <select class="mx-select" id="mx-song-ch" data-mx-song-ch>
                            @foreach ($channels as $i => $ch)
                                <option value="{{ $i + 1 }}" @selected($i + 1 === $songCh)>{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} {{ $ch['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mx-usb-transport">
                        <button type="button" class="mx-btn mx-tkey mx-tkey-play" data-mx-song-play data-mx-song-need disabled
                            data-play="{{ __($ss.'play') }}" data-pause="{{ __($ss.'pause') }}">{{ __($ss.'play') }}</button>
                        <button type="button" class="mx-btn mx-tkey mx-tkey-stop" data-mx-song-stop data-mx-song-need disabled>{{ __($ss.'stop') }}</button>
                        <button type="button" class="mx-btn mx-tkey mx-tkey-loop" data-mx-song-loop aria-pressed="true">{{ __($ss.'loop') }}</button>
                    </div>
                </div>
            </section>
        @endif
    </div>

    <div class="mx-top">
        {{-- Screen --}}
        <section class="mx-lcd" aria-label="{{ __($s.'screen') }}">
            <div class="mx-tabs" role="tablist" aria-label="{{ __($s.'screen') }}">
                @foreach (__($s.'screens') as $key => $label)
                    <button type="button" role="tab" class="mx-tab" id="mx-tab-{{ $key }}" aria-controls="mx-page-{{ $key }}"
                        data-kind="screen" data-value="{{ $key }}" data-ctl="screen.{{ $key }}" aria-selected="{{ $key === 'home' ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="mx-lcd-head">
                <span class="mx-scribble" data-mx-selname data-color="{{ $channels[0]['color'] }}">CH 01 · {{ $channels[0]['name'] }}</span>
                <span class="mx-solo-flag" data-mx-solo-flag hidden>{{ __($s.'solo_active') }}</span>
                @if ($song ?? false)
                    {{-- Which channel the knobs change while a song is on the desk (ui.js fills and shows it). --}}
                    <p class="mx-song-target" data-mx-song-target data-on="{{ __($s.'song.target_on') }}" data-off="{{ __($s.'song.target_off') }}" aria-live="polite" hidden></p>
                @endif
            </div>

            <div class="mx-page" role="tabpanel" id="mx-page-home" aria-labelledby="mx-tab-home" data-page="home">
                <div class="mx-home">
                    @foreach ($channels as $i => $ch)
                        <button type="button" class="mx-tile" data-kind="select" data-ch="{{ $i + 1 }}" data-color="{{ $ch['color'] }}"
                            aria-label="{{ __($s.'channel_strip', ['number' => $i + 1, 'name' => $ch['name']]) }}">
                            <span class="mx-tile-name">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} {{ $ch['name'] }}</span>
                            <span class="mx-meter mx-meter-h" data-meter="ch{{ $i + 1 }}.out" aria-hidden="true"><span class="mx-meter-lit"></span><span class="mx-meter-pk"></span></span>
                            <span class="mx-tile-db" data-text="ch{{ $i + 1 }}.fader"></span>
                        </button>
                    @endforeach
                </div>
                <p class="mx-tip">{{ __($s.'tip_select') }}</p>
            </div>

            <div class="mx-page" role="tabpanel" id="mx-page-config" aria-labelledby="mx-tab-config" data-page="config" hidden>
                <div class="mx-readouts">
                    <div><span class="mx-k">{{ __($s.'input') }}</span><span class="mx-v" data-readout="sel.in"></span></div>
                    <div><span class="mx-k">{{ __($s.'peak') }}</span><span class="mx-v" data-readout="sel.peak"></span></div>
                    <div><span class="mx-k">{{ __($s.'gain') }}</span><span class="mx-v" data-text-leaf="gain"></span></div>
                    <div><span class="mx-k">{{ __($s.'low_cut') }}</span><span class="mx-v" data-text-leaf="lowcut.freq"></span></div>
                    <div><span class="mx-k">{{ __($s.'fader') }}</span><span class="mx-v" data-text-leaf="fader"></span></div>
                </div>
                <div class="mx-bigmeter"><span class="mx-k">{{ __($s.'input') }}</span><span class="mx-meter mx-meter-h mx-meter-xl" data-meter="sel.in" aria-hidden="true"><span class="mx-meter-lit"></span><span class="mx-meter-pk"></span></span><span class="mx-clip" data-clip="sel.in" aria-hidden="true">CLIP</span></div>
                <p class="mx-tip">{{ __($s.'tip_gain') }}</p>
            </div>

            <div class="mx-page" role="tabpanel" id="mx-page-gate" aria-labelledby="mx-tab-gate" data-page="gate" hidden>
                <div class="mx-graph-row">
                    <svg class="mx-graph mx-graph-sq" viewBox="0 0 200 200" role="img" aria-label="{{ __($s.'gate_graph') }}" data-graph="gate">
                        <g class="mx-grid" data-grid="transfer"></g>
                        <line class="mx-thr" data-thr x1="0" y1="0" x2="0" y2="200" />
                        <polyline class="mx-curve" data-curve points="" />
                        <circle class="mx-dot" data-dot r="5" cx="-10" cy="-10" />
                    </svg>
                    <div class="mx-readouts">
                        <div><span class="mx-k">{{ __($s.'gate') }}</span><span class="mx-v" data-mx-gate-state></span></div>
                        <div><span class="mx-k">{{ __($s.'thr') }}</span><span class="mx-v" data-text-leaf="gate.thr"></span></div>
                        <div><span class="mx-k">{{ __($s.'range') }}</span><span class="mx-v" data-text-leaf="gate.range"></span></div>
                        <div><span class="mx-k">{{ __($s.'hold') }}</span><span class="mx-v" data-text-leaf="gate.hold"></span></div>
                    </div>
                </div>
                <p class="mx-tip">{{ __($s.'tip_gate') }}</p>
            </div>

            <div class="mx-page" role="tabpanel" id="mx-page-dyn" aria-labelledby="mx-tab-dyn" data-page="dyn" hidden>
                <div class="mx-graph-row">
                    <svg class="mx-graph mx-graph-sq" viewBox="0 0 200 200" role="img" aria-label="{{ __($s.'dyn_graph') }}" data-graph="dyn">
                        <g class="mx-grid" data-grid="transfer"></g>
                        <line class="mx-thr" data-thr x1="0" y1="0" x2="0" y2="200" />
                        <polyline class="mx-curve" data-curve points="" />
                        <circle class="mx-dot" data-dot r="5" cx="-10" cy="-10" />
                    </svg>
                    <div class="mx-readouts">
                        <div><span class="mx-k">{{ __($s.'gr') }}</span><span class="mx-v" data-readout="sel.gr"></span></div>
                        <div><span class="mx-k">{{ __($s.'thr') }}</span><span class="mx-v" data-text-leaf="dyn.thr"></span></div>
                        <div><span class="mx-k">{{ __($s.'ratio') }}</span><span class="mx-v" data-text-leaf="dyn.ratio"></span></div>
                        <div><span class="mx-k">{{ __($s.'makeup') }}</span><span class="mx-v" data-text-leaf="dyn.makeup"></span></div>
                    </div>
                </div>
                <p class="mx-tip">{{ __($s.'tip_dyn') }}</p>
            </div>

            <div class="mx-page" role="tabpanel" id="mx-page-eq" aria-labelledby="mx-tab-eq" data-page="eq" hidden>
                <svg class="mx-graph" viewBox="0 0 600 220" role="img" aria-label="{{ __($s.'eq_graph') }}" data-graph="eq">
                    <g class="mx-grid" data-grid="eq"></g>
                    <path class="mx-curve" data-curve d="" />
                    <line class="mx-ring-line" data-ring-line x1="0" y1="220" x2="0" y2="220" />
                    @foreach ([1, 2, 3, 4] as $b)
                        <g class="mx-handle" data-handle="{{ $b }}" data-band="{{ $b }}" data-ctl="ch1.eq.band{{ $b }}" data-leaf="eq.band{{ $b }}">
                            <circle r="16" class="mx-handle-hit" />
                            <circle r="9" class="mx-handle-dot" />
                            <text y="4" text-anchor="middle">{{ $b }}</text>
                        </g>
                    @endforeach
                </svg>
                <p class="mx-tip">{{ __($s.'tip_eq') }}</p>
            </div>

            <div class="mx-page" role="tabpanel" id="mx-page-sends" aria-labelledby="mx-tab-sends" data-page="sends" hidden>
                <ul class="mx-rows">
                    @foreach ([1, 2, 3, 4] as $b)
                        <li>
                            <span class="mx-k">{{ __($s.'bus', ['number' => $b]) }}</span>
                            <span class="mx-v" data-text-leaf="send{{ $b }}.level"></span>
                            <span class="mx-v" data-text-leaf="send{{ $b }}.pre"></span>
                            <span class="mx-meter mx-meter-h" data-meter="bus{{ $b }}" aria-hidden="true"><span class="mx-meter-lit"></span><span class="mx-meter-pk"></span></span>
                        </li>
                    @endforeach
                </ul>
                <p class="mx-tip">{{ __($s.'tip_sends') }}</p>
            </div>

            <div class="mx-page" role="tabpanel" id="mx-page-main" aria-labelledby="mx-tab-main" data-page="main" hidden>
                <ul class="mx-rows">
                    <li>
                        <span class="mx-k">{{ __($s.'main') }}</span>
                        <span class="mx-v" data-text="main.fader"></span>
                        <span class="mx-v" data-readout="main"></span>
                        <span class="mx-meter mx-meter-h mx-meter-xl" data-meter="main" aria-hidden="true"><span class="mx-meter-lit"></span><span class="mx-meter-pk"></span></span>
                    </li>
                    @foreach ([1, 2, 3, 4] as $b)
                        <li>
                            <span class="mx-k">{{ __($s.'bus', ['number' => $b]) }}</span>
                            <span class="mx-v"></span>
                            <span class="mx-v" data-readout="bus{{ $b }}"></span>
                            <span class="mx-meter mx-meter-h" data-meter="bus{{ $b }}" aria-hidden="true"><span class="mx-meter-lit"></span><span class="mx-meter-pk"></span></span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Selected channel: one set of knobs for whichever channel is selected. --}}
        <section class="mx-panel" aria-label="{{ __($s.'selected_channel') }}">
            <div class="mx-sec mx-sec-cfg">
                <h2 class="mx-sec-title">{{ __($s.'config') }}</h2>
                <div class="mx-knobs">
                    @include('training.simulator.knob', ['leaf' => 'gain', 'label' => __($s.'gain')])
                    <button type="button" class="mx-key" data-kind="toggle" data-ctl="ch1.lowcut.on" data-leaf="lowcut.on" aria-pressed="false">{{ __($s.'low_cut') }}</button>
                    @include('training.simulator.knob', ['leaf' => 'lowcut.freq', 'label' => __($s.'freq'), 'name' => __($s.'low_cut').' '.__($s.'freq')])
                </div>
            </div>

            <div class="mx-sec mx-sec-gate">
                <h2 class="mx-sec-title">{{ __($s.'gate') }} <span class="mx-led" data-mx-gate-led aria-hidden="true"></span></h2>
                <div class="mx-knobs">
                    <button type="button" class="mx-key" data-kind="toggle" data-ctl="ch1.gate.on" data-leaf="gate.on" aria-pressed="false" aria-label="{{ __($s.'gate') }} {{ __($s.'on') }}">{{ __($s.'on') }}</button>
                    @foreach (['thr', 'range', 'attack', 'hold', 'release'] as $p)
                        @include('training.simulator.knob', ['leaf' => 'gate.'.$p, 'label' => __($s.$p), 'name' => __($s.'gate').' '.__($s.$p)])
                    @endforeach
                </div>
            </div>

            <div class="mx-sec mx-sec-dyn">
                <h2 class="mx-sec-title">{{ __($s.'dyn') }} <span class="mx-meter mx-meter-h mx-meter-gr" data-meter="sel.gr" aria-hidden="true"><span class="mx-meter-lit"></span></span></h2>
                <div class="mx-knobs">
                    <button type="button" class="mx-key" data-kind="toggle" data-ctl="ch1.dyn.on" data-leaf="dyn.on" aria-pressed="false" aria-label="{{ __($s.'dyn') }} {{ __($s.'on') }}">{{ __($s.'on') }}</button>
                    @foreach (['thr', 'ratio', 'attack', 'release', 'makeup'] as $p)
                        @include('training.simulator.knob', ['leaf' => 'dyn.'.$p, 'label' => __($s.$p), 'name' => __($s.'dyn').' '.__($s.$p)])
                    @endforeach
                </div>
            </div>

            <div class="mx-sec mx-sec-sends">
                <h2 class="mx-sec-title">{{ __($s.'sends') }}</h2>
                <div class="mx-knobs mx-knobs-4">
                    @foreach ([1, 2, 3, 4] as $b)
                        <div class="mx-col">
                            @include('training.simulator.knob', ['leaf' => 'send'.$b.'.level', 'label' => __($s.'bus', ['number' => $b])])
                            <button type="button" class="mx-key mx-key-sm" data-kind="toggle" data-ctl="ch1.send{{ $b }}.pre" data-leaf="send{{ $b }}.pre" aria-pressed="false"
                                aria-label="{{ __($s.'bus', ['number' => $b]) }} {{ __($s.'pre') }}">{{ __($s.'pre') }}</button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mx-sec mx-sec-wide">
                <h2 class="mx-sec-title">{{ __($s.'eq') }}
                    <button type="button" class="mx-key mx-key-sm" data-kind="toggle" data-ctl="ch1.eq.on" data-leaf="eq.on" aria-pressed="true" aria-label="{{ __($s.'eq') }} {{ __($s.'on') }}">{{ __($s.'on') }}</button>
                </h2>
                <div class="mx-knobs mx-knobs-4">
                    @foreach ([1, 2, 3, 4] as $b)
                        <div class="mx-col" data-band-col="{{ $b }}">
                            <span class="mx-band-name">{{ $bands[$b - 1] }}</span>
                            @if ($b === 1 || $b === 4)
                                <button type="button" class="mx-key mx-key-sm" data-kind="enum" data-ctl="ch1.eq.band{{ $b }}.type" data-leaf="eq.band{{ $b }}.type"
                                    data-label-shelf="{{ __($s.'shelf') }}" data-label-peq="{{ __($s.'peq') }}" aria-label="{{ $bands[$b - 1] }} type">{{ __($s.'shelf') }}</button>
                            @endif
                            @include('training.simulator.knob', ['leaf' => "eq.band{$b}.gain", 'label' => __($s.'gain'), 'name' => $bands[$b - 1].' '.__($s.'gain')])
                            @include('training.simulator.knob', ['leaf' => "eq.band{$b}.freq", 'label' => __($s.'freq'), 'name' => $bands[$b - 1].' '.__($s.'freq')])
                            @include('training.simulator.knob', ['leaf' => "eq.band{$b}.q", 'label' => __($s.'q'), 'name' => $bands[$b - 1].' '.__($s.'q')])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    {{-- Channel bank + main --}}
    <p class="mx-note mx-swipe">{{ __($s.'swipe') }}</p>
    <div class="mx-bankrow">
        <div class="mx-bank" tabindex="-1">
            @foreach ($channels as $i => $ch)
                @php $n = $i + 1; $label = __($s.'channel_strip', ['number' => $n, 'name' => $ch['name']]); @endphp
                <div class="mx-strip" data-strip="{{ $n }}" role="group" aria-label="{{ $label }}">
                    <span class="mx-scribble" data-color="{{ $ch['color'] }}"><span class="mx-num">{{ str_pad($n, 2, '0', STR_PAD_LEFT) }}</span>{{ $ch['name'] }}</span>
                    <button type="button" class="mx-key mx-key-sel" data-kind="select" data-ch="{{ $n }}" data-ctl="ch{{ $n }}.select" aria-pressed="{{ $n === 1 ? 'true' : 'false' }}" aria-label="{{ __($s.'sel') }} {{ $label }}">{{ __($s.'sel') }}</button>
                    <button type="button" class="mx-key mx-key-solo" data-kind="toggle" data-ctl="ch{{ $n }}.solo" aria-pressed="false" aria-label="{{ __($s.'solo') }} {{ $label }}">{{ __($s.'solo') }}</button>
                    <div class="mx-fwrap">
                        @include('training.simulator.fader', ['ctl' => "ch{$n}.fader", 'name' => __($s.'fader').' '.$label])
                        <span class="mx-meter mx-meter-v" data-meter="ch{{ $n }}.out" aria-hidden="true"><span class="mx-meter-lit"></span><span class="mx-meter-pk"></span></span>
                    </div>
                    <span class="mx-clip" data-clip="ch{{ $n }}.in" aria-hidden="true">CLIP</span>
                    @if ($ring ?? false)
                        {{-- Visual only: ui.js says "ringing" / "stopped ringing" in the status region when it changes. --}}
                        <span class="mx-clip" data-ring="{{ $n }}" aria-hidden="true">{{ __($s.'ring') }}</span>
                    @endif
                    <button type="button" class="mx-key mx-key-mute" data-kind="toggle" data-ctl="ch{{ $n }}.mute" aria-pressed="false" aria-label="{{ __($s.'mute') }} {{ $label }}">{{ __($s.'mute') }}</button>
                    <span class="mx-db" data-text="ch{{ $n }}.fader"></span>
                </div>
            @endforeach
        </div>
        <div class="mx-strip mx-strip-main" role="group" aria-label="{{ __($s.'main') }}">
            <span class="mx-scribble" data-color="white">{{ __($s.'main') }}</span>
            <button type="button" class="mx-key mx-key-clear" data-kind="clear-solo" data-ctl="solo.clear">{{ __($s.'clear_solo') }}</button>
            <span class="mx-solo-led" data-mx-solo-led aria-hidden="true">{{ __($s.'solo') }}</span>
            <div class="mx-fwrap">
                @include('training.simulator.fader', ['ctl' => 'main.fader', 'name' => __($s.'main_fader')])
                <span class="mx-meter mx-meter-v" data-meter="main" aria-hidden="true"><span class="mx-meter-lit"></span><span class="mx-meter-pk"></span></span>
            </div>
            <span class="mx-clip" data-clip="main" aria-hidden="true">CLIP</span>
            <button type="button" class="mx-key mx-key-mute" data-kind="toggle" data-ctl="main.mute" aria-pressed="false" aria-label="{{ __($s.'main_mute') }}">{{ __($s.'mute') }}</button>
            <span class="mx-db" data-text="main.fader"></span>
        </div>
    </div>
</div>
