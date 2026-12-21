{{-- Lesson 6 simulator: a voice-like sound with one boosted problem (mud or harshness). Slide the cut until it goes away.
     Logic: resources/js/training/index.js (sweep). TODO review: the problem ranges (mud 250-400 Hz, harsh 2.5-4 kHz). --}}
<div data-training-sim="sweep" data-kind="eq" data-min="100" data-octaves="6"
    data-targets-mud="[250, 315, 400]" data-targets-harsh="[2500, 3150, 4000]" data-targets="[250, 315, 400]"
    data-found="{{ __('training.lessons.eq.found') }}" data-searching="{{ __('training.lessons.eq.searching') }}">
    <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="{{ __('training.lessons.eq.sim_title') }}">
        @foreach (trans('training.lessons.eq.targets') as $target => $label)
            <button type="button" class="ov-btn aria-pressed:border-primary" data-sim-target="{{ $target }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>
    <label for="eq-freq" class="t-label mt-4 block text-muted">{{ __('training.lessons.eq.cut') }}:
        <output data-sim-readout for="eq-freq" class="text-text">1k Hz</output></label>
    <input id="eq-freq" type="range" min="0" max="600" value="300" step="1" data-sim-input class="mt-2 h-11 w-full cursor-pointer accent-primary">
    <div class="t-label flex justify-between text-muted" aria-hidden="true">
        @foreach (['100', '200', '400', '800', '1.6k', '3.2k', '6.4k'] as $tick)
            <span>{{ $tick }}</span>
        @endforeach
    </div>

    @include('training.partials.meter', ['label' => __('training.lessons.eq.problem')])
    <p data-sim-status aria-live="polite" class="mt-3 min-h-6 font-medium text-text"></p>

    @include('training.partials.audio-controls')
    <button type="button" class="ov-btn mt-2" data-sim-reset>{{ __('training.sim.reset') }}</button>
</div>
