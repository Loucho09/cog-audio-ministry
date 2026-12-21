{{-- Lesson 1 simulator: a mic-like hiss with a ringing tone. Slide the notch (250 Hz to 16 kHz, log) until the ring drops.
     Logic: resources/js/training/index.js (sweep). TODO review: ring pitches and notch width. --}}
<div data-training-sim="sweep" data-kind="ring" data-min="250" data-octaves="6"
    data-targets="[400, 630, 1000, 1600, 2500, 4000]"
    data-found="{{ __('training.lessons.feedback.found') }}" data-searching="{{ __('training.lessons.feedback.searching') }}">
    <label for="notch-freq" class="t-label mt-4 block text-muted">{{ __('training.lessons.feedback.notch') }}:
        <output data-sim-readout for="notch-freq" class="text-text">1k Hz</output></label>
    <input id="notch-freq" type="range" min="0" max="600" value="200" step="1" data-sim-input class="mt-2 h-11 w-full cursor-pointer accent-primary">
    <div class="t-label flex justify-between text-muted" aria-hidden="true">
        @foreach (['250', '500', '1k', '2k', '4k', '8k', '16k'] as $tick)
            <span>{{ $tick }}</span>
        @endforeach
    </div>

    @include('training.partials.meter', ['label' => __('training.lessons.feedback.ring')])
    <p data-sim-status aria-live="polite" class="mt-3 min-h-6 font-medium text-text"></p>

    @include('training.partials.audio-controls')
    <button type="button" class="ov-btn mt-2" data-sim-reset>{{ __('training.sim.reset') }}</button>
</div>
