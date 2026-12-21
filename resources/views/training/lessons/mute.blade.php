{{-- Lesson 4 simulator: for each moment of a service, open only the channels that are needed. No sound.
     Moments and channels: lang/en/training.php (lessons.mute). TODO review: generic moments, not a real order of service. --}}
@php
    $mute = trans('training.lessons.mute');
@endphp
<div data-training-sim="mute" class="mt-4"
    x-data="{
        moments: @js(array_map(fn ($m) => $m['on'], $mute['moments'])),
        step: 0,
        on: [],
        result: null,
        get finished() { return this.step >= this.moments.length },
        toggle(ch) { this.result = null; this.on = this.on.includes(ch) ? this.on.filter((c) => c !== ch) : [...this.on, ch] },
        check() {
            const want = this.moments[this.step];
            this.result = want.length === this.on.length && want.every((c) => this.on.includes(c)) ? 'correct' : 'incorrect';
        },
        next() { this.step++; this.on = []; this.result = null },
    }">
    <div x-show="! finished">
        @foreach ($mute['moments'] as $i => $moment)
            <div x-show="step === {{ $i }}" @if ($i > 0) x-cloak @endif>
                <p class="t-label text-muted">{{ __('training.lessons.mute.moment', ['number' => $i + 1, 'total' => count($mute['moments'])]) }}</p>
                <p class="mt-1 text-lg font-medium text-text">{{ $moment['text'] }}</p>
            </div>
        @endforeach

        <div class="mt-4 grid grid-cols-2 gap-2">
            @foreach ($mute['channels'] as $key => $label)
                <button type="button" data-channel="{{ $key }}" @click="toggle(@js($key))" :aria-pressed="on.includes(@js($key)).toString()" aria-pressed="false"
                    class="flex min-h-16 flex-col items-start justify-between rounded-console border border-border bg-surface p-3 text-left aria-pressed:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
                    <span class="font-medium text-text">{{ $label }}</span>
                    <span class="t-label" :class="on.includes(@js($key)) ? 'text-primary-dark dark:text-primary' : 'text-accent-text'"
                        x-text="on.includes(@js($key)) ? @js($mute['on']) : @js($mute['off'])">{{ $mute['off'] }}</span>
                </button>
            @endforeach
        </div>

        <p aria-live="polite" class="mt-3 min-h-6 font-medium text-text">
            <span x-show="result === 'correct'" x-cloak>{{ $mute['correct'] }}</span>
            <span x-show="result === 'incorrect'" x-cloak>{{ $mute['incorrect'] }}</span>
        </p>
        <div class="mt-2 flex flex-wrap gap-2">
            <button type="button" class="ov-btn ov-btn-main" x-show="result !== 'correct'" @click="check()">{{ $mute['check'] }}</button>
            <button type="button" class="ov-btn ov-btn-main" x-show="result === 'correct'" x-cloak @click="next()">{{ $mute['next'] }}</button>
        </div>
    </div>

    <div x-show="finished" x-cloak aria-live="polite">
        <p class="font-medium text-text">{{ $mute['finished'] }}</p>
        <button type="button" class="ov-btn mt-3" @click="step = 0; on = []; result = null">{{ __('training.sim.reset') }}</button>
    </div>
</div>
