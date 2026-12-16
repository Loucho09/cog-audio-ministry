{{-- Admin learning center, part of the one admin navigation (x-admin-nav), so it is on every admin page:
     the "How to use this page" button and its panel (what the page is for, how to use it, what to remember, the page's own guide),
     and, when this page has a guide, its steps for resources/js/admin-learn.js (it starts on ?learn=<key>). App\Support\AdminTutorials. --}}
@php
    use App\Support\AdminTutorials;

    $user = auth()->user();
    $key = AdminTutorials::forRequest(request());
    $key = $key !== null && AdminTutorials::available($user, $key) ? $key : null;
    $guidesUrl = \App\Filament\Pages\Guides::getUrl();

    $config = null;
    if ($key !== null) {
        $progress = AdminTutorials::progressOf($user);
        $item = AdminTutorials::summaryOf($user, $key, $progress);
        $percent = $item['percent'] ?? 0;
        $status = $item['status'] ?? 'not_started';
        // Every chapter (or the one tutorial) of this page, as a list to pick from; those that run on this very page carry their steps.
        $chapters = [];
        foreach ($item['chapters'] ?: [['key' => null, 'unit' => $key, 'name' => AdminTutorials::name($key), 'status' => $status, 'percent' => $percent]] as $chapter) {
            $here = AdminTutorials::onUnitPage(request(), $key, $chapter['key']);
            $row = $progress->get($chapter['unit']);
            $chapters[] = [
                'chapter' => $chapter['key'],
                'unit' => $chapter['unit'],
                'name' => $chapter['name'],
                'status' => $chapter['status'],
                'percent' => $chapter['percent'],
                'here' => $here,
                'url' => AdminTutorials::unitUrl($chapter['unit'], $chapter['status'] === 'in_progress' ? [] : ['from' => 'start']),
                'steps' => $here ? AdminTutorials::steps($key, $chapter['key']) : [],
                'saveUrl' => route('admin-learn.progress', $chapter['unit']),
                'saved' => ['step' => $row?->step ?? 0, 'completed' => $row?->completed_at !== null],
            ];
        }
        $asked = request()->query('learn') === $key ? request()->query('chapter', 'basics') : null;
        $current = collect($chapters)->first(fn ($c) => $c['here'] && ($asked === null || ($c['chapter'] ?? 'basics') === $asked))
            ?? collect($chapters)->firstWhere('here', true);
        $here = $current !== null;
        $chain = in_array(request()->query('chain'), ['next', 'every'], true) ? request()->query('chain') : null;
        $next = $chain && $current ? AdminTutorials::nextInWalkthrough($user, $current['unit'], $chain) : null;
        $nextName = null;
        if ($next) {
            [$nextKey, $nextChapter] = AdminTutorials::split($next);
            $nextName = AdminTutorials::chapters($nextKey) === [] ? AdminTutorials::name($nextKey) : AdminTutorials::name($nextKey).' · '.AdminTutorials::chapterName($nextKey, $nextChapter);
        }
        $config = [
            'key' => $key,
            'name' => AdminTutorials::name($key),
            'here' => $here,
            'unit' => $current['unit'] ?? $key,
            'chapter' => $current['chapter'] ?? null,
            'steps' => $current['steps'] ?? [],
            'saveUrl' => route('admin-learn.progress', $current['unit'] ?? $key),
            'saved' => $current['saved'] ?? ['step' => 0, 'completed' => false],
            'chapters' => count($chapters) > 1 ? $chapters : [],
            'guidesUrl' => $guidesUrl,
            'next' => $next ? ['name' => $nextName, 'url' => AdminTutorials::unitUrl($next, ['from' => 'start', 'chain' => $chain])] : null,
            'words' => [
                'next' => __('admin_learn.next'), 'back' => __('admin_learn.back'), 'skip' => __('admin_learn.skip'),
                'close' => __('admin_learn.close'), 'finish' => __('admin_learn.finish'), 'step' => __('admin_learn.step'),
                'end_title' => __('admin_learn.end.title'), 'end_body' => __('admin_learn.end.body'), 'end_review' => __('admin_learn.end.review'),
                'end_return' => __('admin_learn.end.return'), 'end_explore' => __('admin_learn.end.explore'), 'end_next' => __('admin_learn.end.next'),
                'all_title' => __('admin_learn.end.all_title'), 'all_body' => __('admin_learn.end.all_body'),
                'chapters' => __('admin_learn.chapter.menu'),
                'chapter_title' => __('admin_learn.chapter.end_title'), 'chapter_body' => __('admin_learn.chapter.end_body'),
                'chapter_next' => __('admin_learn.chapter.next'),
            ],
        ];
        $resume = $item['resume'] ?? $key;
        $mainLabel = __('admin_learn.actions.'.match ($status) { 'completed' => 'review', 'in_progress' => 'resume', default => 'start' });
        $mainUrl = AdminTutorials::unitUrl($status === 'in_progress' ? $resume : ($chapters[0]['unit'] ?? $key), $status === 'in_progress' ? [] : ['from' => 'start']);
        [, $mainChapter] = AdminTutorials::split($status === 'in_progress' ? $resume : ($chapters[0]['unit'] ?? $key));
    }
@endphp
@if ($config)
    <div hidden data-admin-learn="{{ base64_encode(json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) }}"></div>
@endif
<div x-data="{ open: false, from: null }" x-on:admin-learn-close.window="open = false" @keydown.escape.window="if (open) { open = false; from?.focus() }" class="al-help">
    <button type="button" data-admin-help x-on:click="from = $el; open = true; $nextTick(() => $refs.helpPanel.querySelector('a[href], button')?.focus())"
        aria-haspopup="dialog" aria-controls="admin-help" x-bind:aria-expanded="open.toString()" aria-expanded="false"
        aria-label="{{ __('admin_learn.help.button') }}" title="{{ __('admin_learn.help.button') }}" class="al-help-btn an-focus">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6" /><path d="M12 17h.01" /></svg>
    </button>

    <div id="admin-help" x-show="open" x-cloak style="display: none" role="dialog" aria-modal="true" aria-labelledby="admin-help-title" class="an-modal" data-admin-help-panel>
        <div x-on:click="open = false; from?.focus()" class="absolute inset-0 bg-scrim" aria-hidden="true"></div>
        <div x-ref="helpPanel" class="an-panel al-panel">
            <div class="an-panel-head">
                <h2 id="admin-help-title">{{ $key ? AdminTutorials::name($key) : __('admin_learn.help.none_title') }}</h2>
                <button type="button" x-on:click="open = false; from?.focus()" aria-label="{{ __('admin_learn.close') }}" class="an-close an-focus"><x-tabler-icon name="x" class="h-5 w-5" /></button>
            </div>
            @if ($key)
                <div class="al-panel-body">
                    <h3>{{ __('admin_learn.help.for') }}</h3>
                    <p>{{ __("admin_learn.tutorials.{$key}.about") }}</p>
                    <h3>{{ __('admin_learn.help.how') }}</h3>
                    <ul>@foreach ((array) __("admin_learn.tutorials.{$key}.tips") as $tip)<li>{{ $tip }}</li>@endforeach</ul>
                    <h3>{{ __('admin_learn.help.remember') }}</h3>
                    <ul>@foreach ((array) __("admin_learn.tutorials.{$key}.remember") as $note)<li>{{ $note }}</li>@endforeach</ul>
                    @if ($config['chapters'] !== [])
                        <h3>{{ __('admin_learn.chapter.menu') }}</h3>
                        <ol class="al-chapters" data-help-chapters>
                            @foreach ($config['chapters'] as $chapter)
                                <li class="al-chapter" data-chapter="{{ $chapter['chapter'] }}" data-chapter-status="{{ $chapter['status'] }}">
                                    <span class="al-chapter-num" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <a href="{{ $chapter['url'] }}" data-learn-start="{{ $key }}" data-learn-chapter="{{ $chapter['chapter'] }}" @if ($chapter['status'] !== 'in_progress') data-learn-from="start" @endif class="al-chapter-link an-focus">
                                        <span class="al-chapter-name">{{ $chapter['name'] }}</span>
                                        <span class="al-muted al-small">{{ __('admin_learn.center.status.'.$chapter['status']) }} · {{ $chapter['percent'] }}%</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    <div class="al-progress" data-help-progress>
                        <span>{{ __('admin_learn.help.progress', ['percent' => $percent]) }}</span>
                        <span class="al-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" aria-label="{{ __('admin_learn.center.progress') }}"><i style="width: {{ $percent }}%"></i></span>
                    </div>
                </div>
                <div class="al-panel-actions">
                    <a href="{{ $mainUrl }}" data-learn-start="{{ $key }}" data-learn-chapter="{{ $mainChapter ?? 'basics' }}" @if ($status !== 'in_progress') data-learn-from="start" @endif class="al-btn al-btn-main an-focus">{{ $mainLabel }}</a>
                    @if ($status === 'in_progress')
                        <a href="{{ AdminTutorials::unitUrl($resume, ['from' => 'start']) }}" data-learn-start="{{ $key }}" data-learn-chapter="{{ $mainChapter ?? 'basics' }}" data-learn-from="start" class="al-btn an-focus">{{ __('admin_learn.actions.start_again') }}</a>
                    @endif
                    <a href="{{ $guidesUrl }}" data-help-guides class="al-btn an-focus">{{ __('admin_learn.help.all') }}</a>
                </div>
            @else
                <div class="al-panel-body"><p>{{ __('admin_learn.help.none') }}</p></div>
                <div class="al-panel-actions"><a href="{{ $guidesUrl }}" data-help-guides class="al-btn al-btn-main an-focus">{{ __('admin_learn.help.all') }}</a></div>
            @endif
        </div>
    </div>
</div>
