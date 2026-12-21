{{-- Start/stop and notes shared by the sound simulators (resources/js/training/audio.js).
     Sound starts only on the Start tap, plays softly through a limiter, and stops when the page is left. --}}
<div class="mt-4 flex flex-wrap items-center gap-2">
    <button type="button" class="ov-btn ov-btn-main" data-sim-toggle aria-pressed="false"
        data-start="{{ __('training.sim.start') }}" data-stop="{{ __('training.sim.stop') }}">{{ __('training.sim.start') }}</button>
</div>
<p class="ov-note !mt-2" data-sim-tap-note>{{ __('training.sim.tap_note') }}</p>
<p class="ov-note !mt-2" data-sim-no-audio hidden>{{ __('training.sim.no_audio') }}</p>
<p class="ov-note !mt-2" data-sim-reduced hidden>{{ __('training.sim.reduced') }}</p>
