{{-- Stage 1 orientation (TrainingController@orientation, data from App\Services\TrainingLessons).
     Six parts A-F, each with a drawing and an "I've read this" form post (works without JS; the redirect lands on the next part).
     The quiz form exists only once every part is read. Questions come from lang; the answer key stays on the server.
     Phone: one column. PC: a sticky part list beside the parts. --}}
@push('head')
    @vite('resources/css/member-home.css')
@endpush

@php
    $read = $status['sections_read'];
    $allRead = $status['read'] >= $status['total'];
    $current = ($next['type'] ?? null) === 'orientation' ? $next['key'] : null;
    $result = session('orientation_result');
@endphp

<x-app-layout :title="__('training.orientation.title').' · '.__('training.title')">
    <div class="ov mh" data-training-orientation>
        <header data-enter class="cog-head">
            <div class="cog-head-main">
                <p class="cog-page-kicker mh-caps">{{ __('training.orientation.stage') }} · {{ __('training.title') }}</p>
                <h1 class="cog-head-title">{{ __('training.orientation.title') }}</h1>
                <p class="cog-head-sub">{{ __('training.orientation.lead') }}</p>
                {{-- Decorative level meter; still when the device asks for less motion. --}}
                <div class="mt-3 flex h-8 items-end gap-1" aria-hidden="true">
                    @foreach ([40, 70, 55, 90, 65, 100, 75, 50, 85, 60, 95, 45, 70, 80, 55, 65] as $i => $height)
                        <span class="w-1.5 origin-bottom rounded-sm bg-primary/60 motion-safe:animate-equalizer" style="height: {{ $height }}%; animation-delay: -{{ ($i * 137) % 1100 }}ms"></span>
                    @endforeach
                </div>
                <p class="mt-2">
                    <a href="{{ route('training.index') }}" class="ov-link inline-flex min-h-11 items-center gap-1"><x-tabler-icon name="chevron-left" class="h-4 w-4" />{{ __('training.orientation.back') }}</a>
                </p>
            </div>
        </header>

        @foreach ($errors->all() as $message)
            <x-account-flash error>{{ $message }}</x-account-flash>
        @endforeach

        <div class="grid gap-2 lg:grid-cols-[16rem_1fr] lg:items-start">
            {{-- Progress and the part list. --}}
            <nav data-enter aria-labelledby="progress-heading" class="ov-card lg:sticky lg:top-4">
                <h2 id="progress-heading" class="ov-title">{{ __('training.orientation.title') }}</h2>
                <p class="t-label mt-1 text-muted" aria-live="polite" data-orientation-progress>{{ __('training.orientation.progress', ['read' => $status['read'], 'total' => $status['total']]) }}</p>
                <div class="mt-2 flex gap-1" aria-hidden="true">
                    @foreach ($sections as $section)
                        <span @class(['h-1.5 flex-1 rounded-sm', 'bg-primary' => in_array($section['key'], $read, true), 'bg-border' => ! in_array($section['key'], $read, true)])></span>
                    @endforeach
                </div>
                @if ($current)
                    <a href="#section-{{ $current }}" class="ov-btn ov-btn-main mt-3 w-full justify-center">{{ __('training.orientation.resume') }}</a>
                @endif
                <ol class="mt-3 space-y-1">
                    @foreach ($sections as $letter => $section)
                        <li>
                            <a href="#section-{{ $section['key'] }}" @if ($section['key'] === $current) aria-current="step" @endif
                                class="flex min-h-11 items-center gap-3 rounded-console px-2 text-sm text-text hover:bg-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
                                <span class="t-label w-5 shrink-0 text-muted">{{ strtoupper($letter) }}</span>
                                <span class="flex-1">{{ $section['title'] }}</span>
                                @if (in_array($section['key'], $read, true))
                                    <x-tabler-icon name="check" class="h-4 w-4 text-primary-dark dark:text-primary" />
                                    <span class="sr-only">{{ __('training.orientation.read_done') }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                    <li>
                        <a href="#quiz" class="flex min-h-11 items-center gap-3 rounded-console px-2 text-sm text-text hover:bg-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
                            <span class="t-label w-5 shrink-0 text-muted">?</span>
                            <span class="flex-1">{{ __('training.orientation.quiz_title') }}</span>
                            @if ($status['passed'])
                                <x-tabler-icon name="check" class="h-4 w-4 text-primary-dark dark:text-primary" />
                            @elseif (! $allRead)
                                <x-tabler-icon name="lock" class="h-4 w-4 text-muted" />
                            @endif
                        </a>
                    </li>
                </ol>
            </nav>

            <div class="space-y-2">
                @foreach ($sections as $letter => $section)
                    @php $isRead = in_array($section['key'], $read, true); @endphp
                    <section id="section-{{ $section['key'] }}" data-orientation-section="{{ $section['key'] }}" aria-labelledby="part-{{ $section['key'] }}"
                        @if ($section['key'] === $current) aria-current="step" @endif
                        @class(['ov-card scroll-mt-20', 'border-primary' => $section['key'] === $current])>
                        <div class="ov-card-head">
                            <div>
                                <p class="t-label text-muted">{{ __('training.orientation.part', ['letter' => strtoupper($letter)]) }}</p>
                                <h2 id="part-{{ $section['key'] }}" class="ov-title">{{ $section['title'] }}</h2>
                            </div>
                            @if ($isRead)
                                <span class="inline-flex items-center gap-1 text-sm font-medium text-primary-dark dark:text-primary"><x-tabler-icon name="check" class="h-4 w-4" />{{ __('training.orientation.read_done') }}</span>
                            @elseif ($section['key'] === $current)
                                <span class="t-label text-primary-dark dark:text-primary">{{ __('training.orientation.up_next') }}</span>
                            @endif
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2 sm:items-center">
                            @include('training.partials.orientation-art', ['key' => $section['key']])
                            <p class="text-text">{{ $section['body'] }}</p>
                        </div>
                        @unless ($isRead)
                            <form method="POST" action="{{ route('training.orientation.read', $section['key']) }}" class="mt-4">
                                @csrf
                                <button type="submit" @class(['group ov-btn min-h-11', 'ov-btn-main' => $section['key'] === $current])>
                                    <x-loading-label :loading-text="__('training.saving')">{{ __('training.orientation.read_button') }}</x-loading-label>
                                </button>
                            </form>
                        @endunless
                    </section>
                @endforeach

                {{-- Quiz: locked until every part is read; result and unlocked state after a try. --}}
                <section id="quiz" data-enter aria-labelledby="quiz-heading" class="ov-card scroll-mt-20" data-orientation-quiz>
                    <div class="ov-card-head">
                        <h2 id="quiz-heading" class="ov-title">{{ __('training.orientation.quiz_title') }}</h2>
                        @if ($status['best_score'] !== null)
                            <span class="t-label text-muted">{{ __('training.best', ['score' => $status['best_score']]) }}</span>
                        @endif
                    </div>

                    <div aria-live="polite">
                        @if ($result)
                            <div data-orientation-result="{{ $result['passed'] ? 'pass' : 'fail' }}" class="mb-4 rounded-console border border-border bg-background p-4">
                                <p class="t-label text-muted">{{ __('training.orientation.result_title') }}</p>
                                {{-- The score shows on a pass only: a failed score would tell how many answers were right. --}}
                                @if ($result['passed'])
                                    <p class="mt-1 text-lg font-semibold text-text">{{ __('training.orientation.result_score', ['score' => $result['score'], 'mark' => $passMark]) }}</p>
                                @else
                                    <p class="mt-1 text-text">{{ __('training.orientation.result_fail', ['mark' => $passMark]) }}</p>
                                    <a href="#quiz-form" class="ov-btn mt-3">{{ __('training.orientation.retry') }}</a>
                                @endif
                            </div>
                        @endif

                        @if ($status['passed'])
                            <div data-orientation-unlocked class="rounded-console border border-primary p-4">
                                <p class="flex items-center gap-2 text-lg font-semibold text-text"><x-tabler-icon name="circle-check" class="h-6 w-6 text-primary-dark dark:text-primary" />{{ __('training.orientation.unlocked_title') }}</p>
                                <p class="mt-1 text-text">{{ __('training.orientation.unlocked_note') }}</p>
                                <a href="{{ route('training.index') }}" class="ov-btn ov-btn-main mt-3">{{ __('training.orientation.open_lessons') }}</a>
                            </div>
                        @endif
                    </div>

                    @if (! $status['passed'] && ! $allRead)
                        <p data-orientation-quiz-locked class="flex items-center gap-2 text-text">
                            <x-tabler-icon name="lock" class="h-5 w-5 text-muted" />
                            {{ __('training.orientation.quiz_locked', ['total' => $status['total']]) }}
                        </p>
                    @elseif (! $status['passed'])
                        <form id="quiz-form" method="POST" action="{{ route('training.orientation.quiz') }}" data-orientation-quiz-form class="scroll-mt-20">
                            @csrf
                            <p class="ov-note">{{ __('training.orientation.quiz_note', ['mark' => $passMark]) }}</p>
                            <div class="mt-4 space-y-5">
                                @foreach ($questions as $q => $question)
                                    <fieldset>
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
                            <button type="submit" class="group ov-btn ov-btn-main mt-5">
                                <x-loading-label :loading-text="__('training.orientation.quiz_sending')">{{ __('training.orientation.quiz_submit') }}</x-loading-label>
                            </button>
                        </form>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
