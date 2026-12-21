{{-- Virtual basic training dashboard (TrainingController@index). Every number comes from TrainingLessons::dashboard() ($dash);
     this view only shows it. Stage 1: the orientation card. Stage 2: the practice lessons, locked (no links) until the quiz is passed.
     Phone: one column. Tablet: two (ov-third / ov-two-thirds span half). PC: overview + scores side panel, lessons, achievements + certificate. --}}
@push('head')
    @vite('resources/css/member-home.css')
@endpush

@php
    $orientation = $dash['orientation'];
    $unlocked = $dash['unlocked'];
    $started = $orientation['read'] > 0;
    $allRead = $orientation['read'] >= $orientation['total'];
    $fresh = $dash['fresh'];
    $target = $dash['continue_target'];
@endphp

<x-app-layout :title="__('training.title')">
    <div class="ov mh" data-training-index>
        <header data-enter class="cog-head">
            <div class="cog-head-main">
                <p class="cog-page-kicker mh-caps">{{ __('training.kicker') }}</p>
                <h1 class="cog-head-title">{{ __('training.title') }}</h1>
                <p class="cog-head-sub">{{ __('training.lead') }}</p>
            </div>
        </header>

        @if (session('status'))
            <x-account-flash>{{ session('status') }}</x-account-flash>
        @endif

        {{-- Overall progress and the one main action. --}}
        <section data-enter aria-labelledby="overview-heading" data-training-overview data-stage="{{ $dash['stage'] }}" class="ov-card ov-two-thirds">
            <div class="ov-card-head">
                <div>
                    <p class="t-label text-muted" data-training-stage>{{ __('training.hub.stage_'.$dash['stage']) }}</p>
                    <h2 id="overview-heading" class="ov-title">{{ $fresh ? __('training.hub.start_title') : __('training.hub.overall') }}</h2>
                </div>
                <span class="font-mono text-2xl font-medium text-text" aria-hidden="true">{{ __('training.hub.percent', ['percent' => $dash['percent']]) }}</span>
            </div>
            <p class="t-label text-muted" data-training-steps>{{ __('training.hub.steps', ['done' => $dash['steps_done'], 'total' => $dash['steps_total']]) }}</p>
            <div class="mt-2 h-2 overflow-hidden rounded-sm bg-border" role="progressbar" aria-label="{{ __('training.hub.progress_label') }}"
                aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $dash['percent'] }}"
                aria-valuetext="{{ __('training.hub.steps', ['done' => $dash['steps_done'], 'total' => $dash['steps_total']]) }}">
                <div class="h-full bg-primary" style="width: {{ $dash['percent'] }}%"></div>
            </div>
            <p class="ov-note !mt-3">
                @if ($fresh)
                    {{ __('training.hub.start_note') }}
                @elseif ($dash['stage'] === 'done')
                    {{ __('training.hub.done_note') }}
                @elseif ($target === null)
                    {{ __('training.hub.no_lessons') }}
                @elseif (($target['type'] ?? null) === 'lesson')
                    {{ __('training.hub.next_note', ['title' => $dash['progress'][$target['key']]['lesson']->title]) }}
                @elseif (($target['type'] ?? null) === 'quiz')
                    {{ __('training.hub.quiz_note') }}
                @else
                    {{ __('training.hub.next_note', ['title' => __('training.orientation.sections.'.$target['key'].'.title')]) }}
                @endif
            </p>
            <p class="ov-note !mt-1">{{ __('training.hub.steps_note') }}</p>
            @if ($dash['stage'] === 'done')
                <a href="{{ route('training.simulator') }}" class="ov-btn ov-btn-main mt-3" data-continue-link>{{ __('training.hub.done_button') }}</a>
            @elseif ($target !== null){{-- no lessons open: no button (it would only reload this page) --}}
                <a href="{{ $dash['continue_url'] }}" class="ov-btn ov-btn-main mt-3" data-continue-link>{{ $fresh ? __('training.hub.start') : __('training.hub.continue') }}</a>
            @endif
        </section>

        {{-- Side panel: best score per check. --}}
        <section data-enter aria-labelledby="scores-heading" data-training-scores class="ov-card ov-third">
            <div class="ov-card-head">
                <h2 id="scores-heading" class="ov-title">{{ __('training.hub.scores') }}</h2>
            </div>
            <p class="ov-note">{{ __('training.hub.scores_note') }}</p>
            <dl class="mt-2 divide-y divide-border text-sm">
                <div class="flex items-center justify-between gap-3 py-2">
                    <dt class="font-medium text-text">{{ __('training.hub.orientation_quiz') }}</dt>
                    <dd class="t-label text-right text-muted">
                        {{-- A failed score would tell how many answers were right: the % shows after a pass only. --}}
                        {{ $orientation['passed'] ? $orientation['best_score'].'%' : ($orientation['best_score'] !== null ? __('training.hub.not_passed') : __('training.hub.no_score')) }}
                        @if ($orientation['passed'] && $orientation['completed_at'])
                            <span class="block" data-orientation-passed-on>{{ __('training.hub.passed_on', ['date' => $orientation['completed_at']->translatedFormat('M j, Y')]) }}</span>
                        @endif
                    </dd>
                </div>
                @foreach ($dash['progress'] as $key => $row)
                    <div class="flex items-center justify-between gap-3 py-2" data-score="{{ $key }}">
                        <dt class="text-text">{{ $row['lesson']->title }}</dt>
                        <dd class="t-label shrink-0 text-right text-muted">
                            @if ($row['best_score'] > 0)
                                {{ $row['best_score'].'%' }}
                            @elseif ($row['quiz_score'] === null)
                                {{ __('training.hub.no_score') }}
                            @endif
                            @if ($row['quiz_score'] !== null)
                                <span class="block" data-quiz-score="{{ $key }}">{{ $row['quiz_passed_at']
                                    ? __('training.hub.quiz_passed_on', ['score' => $row['quiz_score'], 'date' => $row['quiz_passed_at']->translatedFormat('M j, Y')])
                                    : __('training.hub.quiz_best') }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- Stage 1: orientation. --}}
        <section data-enter aria-labelledby="orientation-heading" data-orientation-card @class(['ov-card', 'border-primary' => ! $unlocked])>
            <div class="ov-card-head">
                <div>
                    <p class="t-label text-muted">{{ __('training.orientation.stage') }}</p>
                    <h2 id="orientation-heading" class="ov-title">{{ __('training.orientation.title') }}</h2>
                </div>
                @if ($unlocked)
                    <span class="inline-flex items-center gap-1 text-sm font-medium text-primary-dark dark:text-primary"><x-tabler-icon name="check" class="h-4 w-4" />{{ __('training.done') }}</span>
                @endif
            </div>
            <p class="t-label text-muted">{{ __('training.orientation.progress', ['read' => $orientation['read'], 'total' => $orientation['total']]) }}</p>
            <div class="mt-2 flex gap-1" aria-hidden="true">
                @foreach (range(1, $orientation['total']) as $i)
                    <span @class(['h-1.5 flex-1 rounded-sm', 'bg-primary' => $i <= $orientation['read'], 'bg-border' => $i > $orientation['read']])></span>
                @endforeach
            </div>
            <p class="ov-note !mt-3">
                {{ $unlocked ? __('training.orientation.card_passed', ['score' => $orientation['best_score']]) : __('training.orientation.card_note') }}
            </p>
            @if ($unlocked)
                <a href="{{ route('training.orientation') }}" class="ov-btn mt-3" data-orientation-link>{{ __('training.orientation.review') }}</a>
            @else
                <a href="{{ $dash['continue_url'] }}" class="ov-btn mt-3" data-orientation-link>
                    {{ $allRead ? __('training.orientation.take_quiz') : ($started ? __('training.orientation.continue') : __('training.orientation.start')) }}
                </a>
            @endif
        </section>

        {{-- Stage 2: practice lessons, grouped. --}}
        <section data-enter aria-labelledby="lessons-heading" class="ov-card">
            <div class="ov-card-head">
                <div>
                    <p class="t-label text-muted">{{ __('training.stage_two') }}</p>
                    <h2 id="lessons-heading" class="ov-title">{{ __('training.lessons_title') }}</h2>
                </div>
                <span class="t-label text-muted" data-training-progress>{{ __('training.progress', $dash['summary']) }}</span>
            </div>

            @unless ($unlocked)
                <p data-orientation-locked class="mb-3 flex items-start gap-2 rounded-console border border-border bg-background p-3 text-sm text-text">
                    <x-tabler-icon name="lock" class="h-5 w-5 text-muted" />
                    <span>{{ __('training.orientation.locked') }}</span>
                </p>
            @endunless

            @foreach (['completed', 'next', 'pending'] as $group)
                @continue(! $unlocked && $group !== 'pending')
                @continue($group !== 'completed' && $dash['groups'][$group]->isEmpty())
                <h3 class="t-label mb-2 mt-4 text-muted first-of-type:mt-0" data-lesson-group="{{ $group }}">
                    {{ __('training.hub.'.$group) }} · {{ $dash['groups'][$group]->count() }}
                </h3>
                @if ($dash['groups'][$group]->isEmpty())
                    <p class="ov-note">{{ __('training.hub.none_completed') }}</p>
                @endif
                <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($dash['groups'][$group] as $key => $row)
                        @php $meta = __('training.channel', ['number' => str_pad($row['lesson']->number, 2, '0', STR_PAD_LEFT)]).' · '.__('training.minutes', ['minutes' => $row['lesson']->minutes]); @endphp
                        <li>
                            @if ($row['locked'])
                                <div data-lesson="{{ $key }}" data-lesson-locked class="flex h-full flex-col gap-2 rounded-console border border-dashed border-border p-4">
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="t-label text-muted">{{ $meta }}</span>
                                        <span class="t-label inline-flex items-center gap-1 text-muted"><x-tabler-icon name="lock" class="h-4 w-4" />{{ __('training.locked') }}</span>
                                    </span>
                                    <span class="text-lg font-semibold text-text">{{ $row['lesson']->title }}</span>
                                    <span class="text-sm text-muted">{{ $row['lesson']->summary }}</span>
                                    <span class="mt-auto pt-2 text-sm text-muted">{{ __('training.hub.locked_reason') }}</span>
                                </div>
                            @else
                                <a href="{{ $row['url'] }}" data-lesson="{{ $key }}"
                                    @class(['flex h-full min-h-11 flex-col gap-2 rounded-console border bg-surface p-4 transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal', 'border-primary' => $group === 'next', 'border-border' => $group !== 'next'])>
                                    <span class="t-label text-muted">{{ $meta }}</span>
                                    <span class="text-lg font-semibold text-text">{{ $row['lesson']->title }}</span>
                                    <span class="text-sm text-muted">{{ $row['lesson']->summary }}</span>
                                    <span class="mt-auto flex flex-wrap items-center gap-x-2 gap-y-1 pt-2 text-sm">
                                        @if ($row['done'])
                                            <span class="inline-flex items-center gap-1 font-medium text-primary-dark dark:text-primary"><x-tabler-icon name="check" class="h-4 w-4" />{{ __('training.done') }}</span>
                                            @if ($row['best_score'] > 0 || $row['quiz_score'] !== null)
                                                <span class="t-label text-muted">{{ __('training.best', ['score' => $row['quiz_passed'] ? max($row['best_score'], $row['quiz_score'] ?? 0) : $row['best_score']]) }}</span>
                                            @endif
                                            <span class="t-label text-muted">{{ __('training.hub.completed_on', ['date' => $row['completed_at']->translatedFormat('M j, Y')]) }}</span>
                                        @elseif ($row['best_score'] > 0)
                                            <span class="t-label text-muted">{{ __('training.best', ['score' => $row['best_score']]) }}</span>
                                        @else
                                            <span class="text-muted">{{ __('training.not_started') }}</span>
                                        @endif
                                    </span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach

            @if ($unlocked)
                <a href="{{ route('training.simulator') }}" data-simulator-link
                    class="mt-3 flex min-h-11 flex-col gap-1 rounded-console border border-border bg-surface p-4 transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                    <span class="flex flex-col gap-1">
                        <span class="t-label text-muted">{{ __('training.simulator.kicker') }}</span>
                        <span class="text-lg font-semibold text-text">{{ __('training.simulator.card_title') }}</span>
                        <span class="text-sm text-muted">{{ __('training.simulator.card_note') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 text-sm font-medium text-primary-dark dark:text-primary">{{ __('training.simulator.card_open') }}<x-tabler-icon name="chevron-right" class="h-4 w-4" /></span>
                </a>
            @endif
            <p class="ov-note !mt-3">{{ __('training.review_note') }}</p>
        </section>

        {{-- Achievements: worked out from progress, nothing stored. --}}
        <section data-enter aria-labelledby="achievements-heading" data-training-achievements class="ov-card ov-two-thirds">
            <div class="ov-card-head">
                <h2 id="achievements-heading" class="ov-title">{{ __('training.hub.achievements') }}</h2>
                <span class="t-label text-muted">{{ __('training.hub.earned_count', ['earned' => $dash['achievements_earned'], 'total' => count($dash['achievements'])]) }}</span>
            </div>
            <ul class="grid gap-2 sm:grid-cols-2">
                @foreach ($dash['achievements'] as $badge)
                    <li data-achievement="{{ $badge['key'] }}" data-earned="{{ $badge['earned'] ? 'true' : 'false' }}"
                        @class(['flex items-start gap-3 rounded-console border p-3', 'border-primary bg-surface' => $badge['earned'], 'border-dashed border-border' => ! $badge['earned']])>
                        <x-tabler-icon :name="$badge['earned'] ? 'check' : 'lock'" :class="'mt-0.5 h-5 w-5 shrink-0 '.($badge['earned'] ? 'text-primary-dark dark:text-primary' : 'text-muted')" />
                        <span class="flex min-w-0 flex-col">
                            <span @class(['font-medium', 'text-text' => $badge['earned'], 'text-muted' => ! $badge['earned']])>{{ $badge['title'] }}</span>
                            <span class="text-sm text-muted">{{ $badge['description'] }}</span>
                            <span class="t-label mt-1 text-muted">{{ $badge['earned'] ? __('training.hub.earned') : __('training.hub.not_earned') }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Certificate (TrainingCertificates). A link only once it is issued, or the questions are done and the practical is next. --}}
        @php
            $questionsDone = $unlocked && $dash['summary']['total'] > 0 && $dash['summary']['quiz_passed'] >= $dash['summary']['total'];
            $certificateState = $certificate ? ($certificate->isRevoked() ? 'revoked' : 'issued') : ($questionsDone ? 'ready' : 'none');
        @endphp
        <section data-enter aria-labelledby="certificate-heading" data-training-certificate="{{ $certificateState }}" class="ov-card ov-third">
            <div class="ov-card-head">
                <h2 id="certificate-heading" class="ov-title">{{ __('training.hub.certificate') }}</h2>
            </div>
            <p class="ov-note">{{ __(match ($certificateState) {
                'issued' => 'training.hub.certificate_issued',
                'revoked' => 'training.hub.certificate_revoked',
                'ready' => 'training.hub.certificate_ready',
                default => 'training.hub.certificate_note',
            }) }}</p>
            @if ($certificateState === 'issued' || $certificateState === 'ready')
                <a href="{{ route('training.certificate') }}" class="ov-btn mt-3" data-training-certificate-link>{{ __($certificateState === 'issued' ? 'training.hub.certificate_open' : 'training.hub.certificate_status') }}</a>
            @endif
        </section>

        <section data-enter aria-labelledby="soon-heading" class="ov-card">
            <div class="ov-card-head">
                <h2 id="soon-heading" class="ov-title">{{ __('training.coming_soon') }}</h2>
            </div>
            <p class="ov-note">{{ __('training.coming_soon_note') }}</p>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($comingSoon as $lesson)
                    <li data-coming-soon="{{ $lesson->key }}" class="rounded-console border border-dashed border-border p-3">
                        <span class="t-label block text-muted">{{ __('training.channel', ['number' => str_pad($lesson->number, 2, '0', STR_PAD_LEFT)]) }}</span>
                        <span class="block font-medium text-text">{{ $lesson->title }}</span>
                        <span class="block text-sm text-muted">{{ $lesson->summary }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-app-layout>
