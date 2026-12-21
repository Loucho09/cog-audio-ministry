{{-- One training lesson (TrainingController@show): steps, one simulator (training/lessons/<key>.blade.php), then the check.
     Phone: steps, simulator, check in one column. PC: steps beside the simulator, check below.
     The simulator scripts load only here (resources/js/training, started by [data-training-sim] in app.js). --}}
@push('head')
    @vite('resources/css/member-home.css')
@endpush

@php
    $text = 'training.lessons.'.$lesson->key;
    $quiz = trans($text.'.quiz');
    $channel = __('training.channel', ['number' => str_pad($lesson->number, 2, '0', STR_PAD_LEFT)]);
@endphp

<x-app-layout :title="$lesson->title.' · '.__('training.title')">
    <div class="ov mh" data-training-lesson="{{ $lesson->key }}">
        <header data-enter class="cog-head">
            <div class="cog-head-main">
                <p class="cog-page-kicker mh-caps">{{ $channel }} · {{ __('training.minutes', ['minutes' => $lesson->minutes]) }}</p>
                <h1 class="cog-head-title">{{ $lesson->title }}</h1>
                <p class="cog-head-sub">{{ $lesson->summary }}</p>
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

        <div class="grid gap-2 lg:grid-cols-2 lg:items-start">
            <section data-enter aria-labelledby="steps-heading" class="ov-card">
                <div class="ov-card-head">
                    <h2 id="steps-heading" class="ov-title">{{ __('training.steps') }}</h2>
                    @if ($progress['done'])
                        <span class="inline-flex items-center gap-1 text-sm font-medium text-primary-dark dark:text-primary"><x-tabler-icon name="check" class="h-4 w-4" />{{ __('training.done') }}</span>
                    @endif
                </div>
                <ol class="space-y-3">
                    @foreach (trans($text.'.steps') as $i => $step)
                        <li class="flex gap-3">
                            <span class="t-label mt-1 shrink-0 text-muted">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="text-text">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
                <p class="ov-note !mt-4">{{ __('training.review_note') }}</p>
            </section>

            <section data-enter aria-labelledby="sim-heading" class="ov-card lg:sticky lg:top-4">
                <div class="ov-card-head">
                    <div>
                        <p class="t-label text-muted">{{ __('training.try_it') }}</p>
                        <h2 id="sim-heading" class="ov-title">{{ __($text.'.sim_title') }}</h2>
                    </div>
                </div>
                <p class="ov-note">{{ __($text.'.sim_note') }}</p>
                @include('training.lessons.'.$lesson->key)
            </section>
        </div>

        <section data-enter aria-labelledby="check-heading" class="ov-card" data-training-quiz
            x-data="{
                answers: {},
                key: @js(array_column($quiz, 'answer')),
                checked: false,
                missing: false,
                get right() { return this.key.filter((a, i) => Number(this.answers[i]) === a).length },
                get score() { return Math.round(this.right / this.key.length * 100) },
                check() {
                    this.missing = Object.keys(this.answers).length < this.key.length;
                    this.checked = ! this.missing;
                },
            }">
            <div class="ov-card-head">
                <h2 id="check-heading" class="ov-title">{{ __('training.check') }}</h2>
                @if ($progress['best_score'] !== null)
                    <span class="t-label text-muted">{{ __('training.best', ['score' => $progress['best_score']]) }}</span>
                @endif
            </div>
            <p class="ov-note">{{ __('training.check_note', ['mark' => $passMark]) }}</p>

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
                <p x-cloak x-show="checked" class="font-medium text-text" x-text="@js(__('training.score_line')).replace(':right', right).replace(':total', key.length).replace(':score', score)"></p>
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" class="ov-btn" @click="check()" x-show="! checked">{{ __('training.check_button') }}</button>
                <form method="POST" action="{{ route('training.complete', $lesson->key) }}" x-cloak x-show="checked">
                    @csrf
                    <input type="hidden" name="score" :value="score">
                    <button type="submit" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('training.saving')">{{ __('training.save') }}</x-loading-label></button>
                </form>
            </div>
        </section>
    </div>
</x-app-layout>
