{{-- A guided lesson on the mixer simulator (TrainingController@guide). The coach panel (resources/js/training/guide/ui.js)
     runs the guide definition (config training.guides + lang, passed as JSON) through engine.js and points at each control.
     Phone and tablet: coach panel sticks to the top, mixer below. PC (xl): mixer beside a sticky coach column.
     After the last step: common mistakes and a 3-question check; the score is saved through training.complete. --}}
@push('head')
    @vite(['resources/css/member-home.css', 'resources/css/mixer.css'])
@endpush

@php
    $g = 'training.guide.';
    $lang = 'training.guides.'.$guide['id'].'.';
    $quiz = trans($lang.'quiz');
    $total = count($guide['steps']);
@endphp

<x-app-layout :title="$lesson->title.' · '.__('training.title')">
    <div class="ov mh" data-training-guide="{{ $guide['id'] }}">
        <header data-enter class="cog-head">
            <div class="cog-head-main">
                <p class="cog-page-kicker mh-caps">{{ __($g.'kicker') }} · {{ __('training.minutes', ['minutes' => $lesson->minutes]) }}</p>
                <h1 class="cog-head-title">{{ $lesson->title }}</h1>
                <p class="cog-head-sub">{{ __($lang.'lead') }}</p>
                <p class="mt-2">
                    <a href="{{ route('training.index') }}" class="ov-link inline-flex min-h-11 items-center gap-1"><x-tabler-icon name="chevron-left" class="h-4 w-4" />{{ __('training.back') }}</a>
                </p>
            </div>
        </header>

        @if (session('status'))
            <x-account-flash>{{ session('status') }}</x-account-flash>
        @endif
        @foreach ($errors->all() as $message)
            <x-account-flash error>{{ $message }}</x-account-flash>
        @endforeach

        <div class="gd-grid">
            <aside class="gd-coach rounded-console border border-border bg-surface p-4 text-text" aria-labelledby="guide-coach-heading"
                data-guide data-guide-def="{{ json_encode($guide) }}" data-guide-text="{{ json_encode(trans('training.guide')) }}"
                data-user="{{ auth()->id() }}" data-pass="{{ $passMark }}" data-state="idle">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="guide-coach-heading" class="t-label text-muted">{{ __($g.'coach') }} · <span data-guide-count>{{ __($g.'step_of', ['number' => 1, 'total' => $total]) }}</span></h2>
                    @if ($progress['done'])
                        <span class="inline-flex items-center gap-1 text-sm font-medium text-primary-dark dark:text-primary"><x-tabler-icon name="check" class="h-4 w-4" />{{ __('training.done') }}</span>
                    @endif
                </div>
                <ol class="gd-dots mt-2" aria-hidden="true">
                    @foreach ($guide['steps'] as $step)
                        <li data-guide-dot></li>
                    @endforeach
                </ol>

                <p class="mt-3 text-lg font-semibold leading-snug" data-guide-say>{{ $guide['steps'][0]['say'] }}</p>
                <details class="mt-2 text-sm text-muted" data-guide-why-wrap>
                    <summary class="min-h-11 cursor-pointer py-2 font-medium text-text">{{ __($g.'why') }}</summary>
                    <p data-guide-why>{{ $guide['steps'][0]['why'] }}</p>
                </details>
                <p class="gd-feedback mt-2 text-sm" data-guide-feedback hidden></p>
                <p class="mt-2 rounded-console border border-border bg-background p-3 text-sm" data-guide-hint hidden></p>
                <p class="mt-2 text-sm text-muted" data-guide-note hidden></p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" class="ov-btn ov-btn-main" data-guide-start>{{ __($g.'start') }}</button>
                    <button type="button" class="ov-btn ov-btn-main" data-ctl="guide.ack" data-guide-ack hidden>{{ __($g.'ack') }}</button>
                    <button type="button" class="ov-btn" data-guide-hint-btn hidden>{{ __($g.'hint') }}</button>
                    <button type="button" class="ov-btn" data-guide-pause aria-pressed="false" hidden>{{ __($g.'pause') }}</button>
                    <button type="button" class="ov-btn" data-guide-restart hidden>{{ __($g.'restart') }}</button>
                </div>
                <p class="mt-2 text-xs text-muted" data-guide-reduced hidden>{{ __($g.'reduced') }}</p>
                <p class="sr-only" data-guide-live aria-live="polite"></p>
            </aside>

            <div class="gd-main">
                @include('training.simulator.mixer', ['ring' => $guide['ring']])
            </div>
        </div>

        {{-- Overlay: highlight ring and pointer over the current control. Never takes clicks. --}}
        <div class="gd-layer" data-guide-layer aria-hidden="true" hidden>
            <div class="gd-ring" data-guide-ring></div>
            <svg class="gd-hand" data-guide-hand viewBox="0 0 24 24"><path d="M4 2 L4 18 L8.5 13.5 L11.5 21 L14.5 19.7 L11.5 12.5 L18 12.5 Z" /></svg>
        </div>

        <section id="guide-check" class="ov-card" aria-labelledby="guide-check-heading" data-guide-check x-cloak x-show="done"
            x-data="{
                done: false,
                steps: 0,
                answers: {},
                key: @js(array_column($quiz, 'answer')),
                checked: false,
                missing: false,
                get right() { return this.key.filter((a, i) => Number(this.answers[i]) === a).length },
                get quiz() { return Math.round(this.right / this.key.length * 100) },
                {{-- Lesson score: steps 70%, questions 30%. Client-supplied, self-study only (see Known limits). --}}
                get score() { return Math.round(this.steps * 0.7 + this.quiz * 0.3) },
                check() {
                    this.missing = Object.keys(this.answers).length < this.key.length;
                    this.checked = ! this.missing;
                },
            }"
            @guide-done.window="done = true; steps = $event.detail.score"
            @guide-restart.window="done = false; checked = false; answers = {}">
            <div class="ov-card-head">
                <h2 id="guide-check-heading" class="ov-title">{{ __('training.check') }}</h2>
                @if ($progress['best_score'] !== null)
                    <span class="t-label text-muted">{{ __('training.best', ['score' => $progress['best_score']]) }}</span>
                @endif
            </div>

            <h3 class="t-label text-muted">{{ __($g.'mistakes') }}</h3>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-text">
                @foreach (trans($lang.'mistakes') as $mistake)
                    <li>{{ $mistake }}</li>
                @endforeach
            </ul>

            <template x-if="steps < {{ $passMark }}">
                <p class="mt-4 font-medium text-text">{{ __($g.'retry_title') }}</p>
            </template>
            <div x-show="steps >= {{ $passMark }}">
                <p class="ov-note !mt-4">{{ __('training.check_note', ['mark' => $passMark]) }}</p>
                <div class="mt-4 space-y-5">
                    @foreach ($quiz as $q => $question)
                        <fieldset data-question="{{ $q }}">
                            <legend class="mb-2 font-medium text-text">{{ $q + 1 }}. {{ $question['q'] }}</legend>
                            <div class="grid gap-2 sm:grid-cols-3">
                                @foreach ($question['options'] as $o => $option)
                                    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-console border border-border px-3 py-2 has-[:checked]:border-primary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-signal">
                                        <input type="radio" name="q{{ $q }}" value="{{ $o }}" x-model="answers[{{ $q }}]" @change="checked = false" class="h-5 w-5 accent-primary">
                                        <span class="text-text">{{ $option }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p x-cloak x-show="checked" class="mt-2 text-sm" :class="Number(answers[{{ $q }}]) === key[{{ $q }}] ? 'text-primary-dark dark:text-primary' : 'text-accent-text'">
                                <span x-show="Number(answers[{{ $q }}]) === key[{{ $q }}]">{{ __('training.right') }}</span>
                                <span x-show="Number(answers[{{ $q }}]) !== key[{{ $q }}]">{{ __('training.wrong') }} {{ $question['options'][$question['answer']] }}</span>
                            </p>
                        </fieldset>
                    @endforeach
                </div>

                <div class="mt-5 space-y-3" aria-live="polite">
                    <p x-cloak x-show="missing" class="text-sm text-accent-text">{{ __('training.answer_all') }}</p>
                    <p x-cloak x-show="checked" class="font-medium text-text"
                        x-text="@js(__($g.'final_line')).replace(':steps', steps).replace(':quiz', quiz).replace(':score', score)"></p>
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" class="ov-btn" @click="check()" x-show="! checked">{{ __('training.check_button') }}</button>
                    <form method="POST" action="{{ route('training.complete', $guide['id']) }}" x-cloak x-show="checked" data-guide-save>
                        @csrf
                        <input type="hidden" name="score" :value="score">
                        <button type="submit" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('training.saving')">{{ __('training.save') }}</x-loading-label></button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
