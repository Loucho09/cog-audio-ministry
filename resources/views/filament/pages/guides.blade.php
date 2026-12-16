{{-- Guides & Tutorials (App\Filament\Pages\Guides): the admin learning center. Overall progress, the full walkthrough, where you left off,
     and every page's own guide with its status, progress, last opened date and Start / Resume / Review. Search and the Finished /
     Not finished lists run in the browser (Alpine); progress comes from App\Support\AdminTutorials. Look: resources/css/admin-learn.css. --}}
<x-filament-panels::page>
    @php
        $index = array_map(fn ($item) => ['w' => \Illuminate\Support\Str::lower($item['name'].' '.$item['about']), 'done' => $item['status'] === 'completed'], $summary);
    @endphp
    <div class="al-center" data-guides x-data="{
        q: '',
        show: 'all',
        items: @js($index),
        match(item) { return (! this.q || item.w.includes(this.q.trim().toLowerCase())) && (this.show === 'all' || (this.show === 'completed') === item.done) },
        get none() { return ! this.items.some((item) => this.match(item)) },
    }">
        <section class="al-glass al-hero" aria-labelledby="al-overall">
            <div class="al-hero-main">
                <h2 id="al-overall">{{ __('admin_learn.center.overall') }}</h2>
                <p class="al-big" data-overall>{{ $overall }}%</p>
                <span class="al-bar al-bar-lg" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $overall }}" aria-labelledby="al-overall"><i style="width: {{ $overall }}%"></i></span>
                <p class="al-muted">{{ __('admin_learn.center.overall_sub', ['done' => $finished, 'count' => count($summary)]) }}</p>
            </div>
            <div class="al-hero-side" data-walkthrough-card>
                <h3>{{ __('admin_learn.center.walkthrough') }}</h3>
                @if ($walkthroughUrl)
                    <p class="al-muted">{{ __('admin_learn.center.walkthrough_body') }}</p>
                    <a href="{{ $walkthroughUrl }}" data-walkthrough-go class="al-btn al-btn-main an-focus">{{ __($walkthroughStarted ? 'admin_learn.center.walkthrough_resume' : 'admin_learn.center.walkthrough_start') }}</a>
                @else
                    <p class="al-muted">{{ __('admin_learn.center.walkthrough_done') }}</p>
                @endif
                <form method="POST" action="{{ route('admin-learn.restart-all') }}" data-restart-all>
                    @csrf
                    <button type="submit" class="al-btn an-focus">{{ __('admin_learn.center.restart_all') }}</button>
                </form>
                <p class="al-muted al-small">{{ __('admin_learn.center.restart_all_note') }}</p>
            </div>
        </section>

        @if ($current)
            <section class="al-glass al-current" data-current-guide aria-labelledby="al-current">
                <div>
                    <h2 id="al-current">{{ __('admin_learn.center.current') }}</h2>
                    <p>{{ __('admin_learn.center.current_line', ['name' => $current['name'], 'step' => $current['step'] + 1, 'total' => $current['total']]) }}</p>
                </div>
                <a href="{{ \App\Support\AdminTutorials::url($current['key'], ['learn' => $current['key']]) }}" class="al-btn al-btn-main an-focus">{{ __('admin_learn.actions.resume') }}</a>
            </section>
        @endif

        <div class="al-tools">
            <label class="al-search">
                <span class="sr-only">{{ __('admin_learn.center.search') }}</span>
                <x-tabler-icon name="search" class="h-5 w-5" />
                <input type="search" x-model="q" data-guides-search placeholder="{{ __('admin_learn.center.search_placeholder') }}" aria-label="{{ __('admin_learn.center.search') }}">
            </label>
            <div class="al-tabs" role="group" aria-label="{{ __('admin_learn.center.show') }}">
                @foreach (['all', 'completed', 'incomplete'] as $tab)
                    <button type="button" x-on:click="show = '{{ $tab }}'" x-bind:aria-pressed="(show === '{{ $tab }}').toString()" aria-pressed="{{ $tab === 'all' ? 'true' : 'false' }}" data-guides-tab="{{ $tab }}" class="al-tab an-focus">{{ __('admin_learn.center.'.$tab) }}</button>
                @endforeach
            </div>
        </div>

        <ul class="al-list" role="list">
            @foreach ($summary as $item)
                @php
                    $action = match ($item['status']) { 'completed' => 'review', 'in_progress' => 'resume', default => 'start' };
                    $url = \App\Support\AdminTutorials::url($item['key'], array_filter(['learn' => $item['key'], 'from' => $item['status'] === 'in_progress' ? null : 'start']));
                @endphp
                <li class="al-glass al-item" data-guide="{{ $item['key'] }}" data-status="{{ $item['status'] }}"
                    x-show="match(items[{{ $loop->index }}])">
                    <div class="al-item-head">
                        <h3>{{ $item['name'] }}</h3>
                        <span @class(['al-badge', 'is-done' => $item['status'] === 'completed', 'is-going' => $item['status'] === 'in_progress'])>{{ __('admin_learn.center.status.'.$item['status']) }}</span>
                    </div>
                    <p class="al-muted">{{ $item['about'] }}</p>
                    <div class="al-progress">
                        <span>{{ __('admin_learn.center.progress') }}: {{ $item['percent'] }}%</span>
                        <span class="al-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item['percent'] }}" aria-label="{{ $item['name'] }}"><i style="width: {{ $item['percent'] }}%"></i></span>
                    </div>
                    <p class="al-muted al-small">
                        {{ $item['last_seen_at'] ? __('admin_learn.center.last_seen', ['date' => $item['last_seen_at']->timezone(config('app.timezone'))->format('M j, Y')]) : __('admin_learn.center.never') }}
                        @if ($item['completed_at']) · {{ __('admin_learn.center.finished_on', ['date' => $item['completed_at']->timezone(config('app.timezone'))->format('M j, Y')]) }}@endif
                        · {{ __('admin_learn.center.steps', ['count' => $stepCount($item['key'])]) }}
                    </p>
                    <div class="al-item-actions">
                        <a href="{{ $url }}" data-guide-action="{{ $action }}" class="al-btn al-btn-main an-focus">{{ __('admin_learn.actions.'.$action) }}</a>
                        @if ($item['status'] === 'in_progress')
                            <a href="{{ \App\Support\AdminTutorials::url($item['key'], ['learn' => $item['key'], 'from' => 'start']) }}" data-guide-action="start_again" class="al-btn an-focus">{{ __('admin_learn.actions.start_again') }}</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="al-muted" x-show="none" x-cloak style="display: none" data-guides-empty>{{ __('admin_learn.center.none_found') }}</p>
    </div>
</x-filament-panels::page>
