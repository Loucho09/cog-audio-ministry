{{-- A guided lesson on the mixer simulator (TrainingController@guide). The coach panel (resources/js/training/guide/ui.js)
     runs the guide definition (config training.guides + lang, passed as JSON) through engine.js and points at each control.
     Phone and tablet: coach panel sticks to the top, mixer below. PC (xl): mixer beside a sticky coach column.
     After the last step: common mistakes, the practice score (self-study, training.complete) and 3 questions scored
     on the server (training.quiz). --}}
@push('head')
    @vite(['resources/css/member-home.css', 'resources/css/mixer.css'])
@endpush

@php
    $g = 'training.guide.';
    $lang = 'training.guides.'.$guide['id'].'.';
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

        {{-- After the steps: the practice score (self-study, from this device) and the questions, which the server scores.
             Questions come from TrainingLessons::questions (no answer key); the page never says which answer was right. --}}
        <section id="guide-check" class="ov-card" aria-labelledby="guide-check-heading" data-guide-check x-cloak x-show="done"
            x-data="{ done: false, steps: 0 }"
            @guide-done.window="done = true; steps = $event.detail.score"
            @guide-restart.window="done = false">
            <div class="ov-card-head">
                <h2 id="guide-check-heading" class="ov-title">{{ __('training.check') }}</h2>
                <span class="flex flex-wrap gap-x-3">
                    @if ($progress['best_score'])
                        <span class="t-label text-muted">{{ __($g.'practice_best', ['score' => $progress['best_score']]) }}</span>
                    @endif
                    @if ($progress['quiz_score'] !== null)
                        {{-- The % shows after a pass only: a failed score would tell how many answers were right. --}}
                        <span class="t-label text-muted">{{ $progress['quiz_passed'] ? __($g.'quiz_passed', ['score' => $progress['quiz_score']]) : __($g.'quiz_best') }}</span>
                    @endif
                </span>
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
                <p class="mt-4 font-medium text-text" x-text="@js(__($g.'final_line')).replace(':steps', steps)"></p>
                <form method="POST" action="{{ route('training.complete', $guide['id']) }}" class="mt-3" data-guide-save>
                    @csrf
                    <input type="hidden" name="score" :value="steps">
                    <button type="submit" class="group ov-btn"><x-loading-label :loading-text="__('training.saving')">{{ __($g.'save_practice') }}</x-loading-label></button>
                </form>

                @if ($questions === [])
                    <p class="ov-note mt-6">{{ __($g.'quiz_none') }}</p>
                @else
                <form method="POST" action="{{ route('training.quiz', $guide['id']) }}" class="mt-6" data-guide-quiz>
                    @csrf
                    <input type="hidden" name="version" value="{{ $questionsVersion }}">{{-- questions changed meanwhile: sent back, not scored --}}
                    <h3 class="t-label text-muted">{{ __($g.'quiz_title') }}</h3>
                    <p class="ov-note !mt-2">{{ __($g.'quiz_note', ['mark' => $passMark]) }}</p>
                    <div class="mt-4 space-y-5">
                        @foreach ($questions as $q => $question)
                            <fieldset data-question="{{ $q }}">
                                <legend class="mb-2 font-medium text-text">{{ $q + 1 }}. {{ $question['q'] }}</legend>
                                <div class="grid gap-2 sm:grid-cols-3">
                                    @foreach ($question['options'] as $o => $option)
                                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-console border border-border px-3 py-2 has-[:checked]:border-primary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-signal">
                                            <input type="radio" name="answers[{{ $q }}]" value="{{ $o }}" required @checked((string) old("answers.$q") === (string) $o) class="h-5 w-5 accent-primary">
                                            <span class="text-text">{{ $option }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                    <button type="submit" class="group ov-btn ov-btn-main mt-5"><x-loading-label :loading-text="__($g.'quiz_checking')">{{ __($g.'quiz_submit') }}</x-loading-label></button>
                </form>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>
