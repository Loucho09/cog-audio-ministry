{{-- Admin learning center, part of the one admin navigation (x-admin-nav), so it is on every admin page:
     the "How to use this page" button and its panel (what the page is for, how to use it, what to remember, the page's own guide),
     and, when this page has a guide, its steps for resources/js/admin-learn.js (it starts on ?learn=<key>). App\Support\AdminTutorials. --}}
@php
    use App\Support\AdminTutorials;

    $user = auth()->user();
    $key = AdminTutorials::forRequest(request());
    $key = $key !== null && AdminTutorials::available($user, $key) ? $key : null;
    $row = $key ? $user->tutorialProgress()->where('tutorial', $key)->first() : null;
    $percent = $row?->percent() ?? 0;
    $status = $row?->completed_at ? 'completed' : ($row && $row->furthest > 0 ? 'in_progress' : 'not_started');
    $here = $key !== null && AdminTutorials::onTutorialPage(request(), $key);
    $guidesUrl = \App\Filament\Pages\Guides::getUrl();

    $config = null;
    if ($key !== null) {
        $chain = in_array(request()->query('chain'), ['next', 'every'], true) ? request()->query('chain') : null;
        $next = $chain ? AdminTutorials::nextInWalkthrough($user, $key, $chain) : null;
        $config = [
            'key' => $key,
            'name' => AdminTutorials::name($key),
            'here' => $here,
            'steps' => AdminTutorials::steps($key),
            'saveUrl' => route('admin-learn.progress', $key),
            'guidesUrl' => $guidesUrl,
            'saved' => ['step' => $row?->step ?? 0, 'completed' => $row?->completed_at !== null],
            'next' => $next ? ['name' => AdminTutorials::name($next), 'url' => AdminTutorials::url($next, ['learn' => $next, 'from' => 'start', 'chain' => $chain])] : null,
            'words' => [
                'next' => __('admin_learn.next'), 'back' => __('admin_learn.back'), 'skip' => __('admin_learn.skip'),
                'close' => __('admin_learn.close'), 'finish' => __('admin_learn.finish'), 'step' => __('admin_learn.step'),
                'end_title' => __('admin_learn.end.title'), 'end_body' => __('admin_learn.end.body'), 'end_review' => __('admin_learn.end.review'),
                'end_return' => __('admin_learn.end.return'), 'end_explore' => __('admin_learn.end.explore'), 'end_next' => __('admin_learn.end.next'),
                'all_title' => __('admin_learn.end.all_title'), 'all_body' => __('admin_learn.end.all_body'),
            ],
        ];
        $mainLabel = __('admin_learn.actions.'.match ($status) { 'completed' => 'review', 'in_progress' => 'resume', default => 'start' });
        $mainUrl = AdminTutorials::url($key, array_filter(['learn' => $key, 'from' => $status === 'in_progress' ? null : 'start']));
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
                    <div class="al-progress" data-help-progress>
                        <span>{{ __('admin_learn.help.progress', ['percent' => $percent]) }}</span>
                        <span class="al-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" aria-label="{{ __('admin_learn.center.progress') }}"><i style="width: {{ $percent }}%"></i></span>
                    </div>
                </div>
                <div class="al-panel-actions">
                    <a href="{{ $mainUrl }}" data-learn-start="{{ $key }}" @if ($status !== 'in_progress') data-learn-from="start" @endif class="al-btn al-btn-main an-focus">{{ $mainLabel }}</a>
                    @if ($status === 'in_progress')
                        <a href="{{ AdminTutorials::url($key, ['learn' => $key, 'from' => 'start']) }}" data-learn-start="{{ $key }}" data-learn-from="start" class="al-btn an-focus">{{ __('admin_learn.actions.start_again') }}</a>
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
