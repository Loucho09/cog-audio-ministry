{{-- Lesson 2 simulator: a talking-like tone into a gain knob. Meter from -60 to +6 dB; the blue zone is -18 to -6 dB.
     Logic: resources/js/training/index.js (level, kind gain). TODO review: target zone numbers. --}}
<div data-training-sim="level" data-kind="gain"
    data-low="{{ __('training.lessons.gain.low') }}" data-good="{{ __('training.lessons.gain.good') }}" data-high="{{ __('training.lessons.gain.clip') }}">
    <label for="gain-knob" class="t-label mt-4 block text-muted">{{ __('training.lessons.gain.gain') }}:
        <output data-sim-readout for="gain-knob" class="text-text">+0 dB</output></label>
    <input id="gain-knob" type="range" min="-10" max="40" value="0" step="1" data-sim-input class="mt-2 h-11 w-full cursor-pointer accent-primary">

    @include('training.partials.meter', ['label' => __('training.sim.level'), 'zone' => [round(42 / 66 * 100), round(54 / 66 * 100)]])
    <div class="t-label relative h-5 text-muted" aria-hidden="true"><span class="absolute left-0">-60</span><span class="absolute -translate-x-1/2" style="left: 64%">-18</span><span class="absolute -translate-x-1/2" style="left: 91%">0</span></div>
    <p data-sim-status aria-live="polite" class="mt-3 min-h-6 font-medium text-text"></p>

    @include('training.partials.audio-controls')
</div>
