{{-- Guides & Tutorials (App\Filament\Pages\Guides): the admin learning center. Overall progress, the full walkthrough, where you left off,
     and every page's own guide with its status, progress, last opened date and Start / Resume / Review. Search and the Finished /
     Not finished lists run in the browser (Alpine); progress comes from App\Support\AdminTutorials. Look: resources/css/admin-learn.css. --}}
<x-filament-panels::page>
    @php
        $index = array_map(fn ($item) => ['w' => \Illuminate\Support\Str::lower($item['name'].' '.$item['about'].' '.implode(' ', array_column($item['chapters'], 'name'))), 'done' => $item['status'] === 'completed'], $summary);
        $action = fn (string $status) => match ($status) { 'completed' => 'review', 'in_progress' => 'resume', default => 'start' };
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
                    <p>{{ __('admin_learn.center.current_line', ['name' => $current['resume_name'], 'step' => $current['step'] + 1, 'total' => $current['total']]) }}</p>
                </div>
                <a href="{{ $unitUrl($current['resume']) }}" class="al-btn al-btn-main an-focus">{{ __('admin_learn.actions.resume') }}</a>
            </section>
        @endif

        <div class="al-tools">
            <label class="al-search">
                <x-tabler-icon name="search" class="al-search-icon" aria-hidden="true" />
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
                    $going = $item['status'] === 'in_progress';
                    $url = $unitUrl($going ? $item['resume'] : ($item['chapters'][0]['unit'] ?? $item['key']), $going ? [] : ['from' => 'start']);
                @endphp
                <li class="al-glass al-item" id="guide-{{ $item['key'] }}" data-guide="{{ $item['key'] }}" data-status="{{ $item['status'] }}"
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
                        · {{ $item['chapters'] === [] ? __('admin_learn.center.steps', ['count' => $stepCount($item['key'])]) : __('admin_learn.center.chapter_count', ['count' => count($item['chapters'])]) }}
                    </p>
                    @if ($item['chapters'] !== [])
                        <ol class="al-chapters" aria-label="{{ __('admin_learn.center.chapters_of', ['name' => $item['name']]) }}" data-chapters>
                            @foreach ($item['chapters'] as $chapter)
                                <li class="al-chapter" data-chapter="{{ $chapter['key'] }}" data-chapter-status="{{ $chapter['status'] }}">
                                    <span class="al-chapter-num" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <span class="al-chapter-text">
                                        <span class="al-chapter-name">{{ $chapter['name'] }}</span>
                                        <span class="al-muted al-small">{{ __('admin_learn.center.status.'.$chapter['status']) }} · {{ $chapter['percent'] }}% · {{ __('admin_learn.center.steps', ['count' => $chapter['steps']]) }}</span>
                                    </span>
                                    <a href="{{ $unitUrl($chapter['unit'], $chapter['status'] === 'in_progress' ? [] : ['from' => 'start']) }}" data-chapter-action="{{ $action($chapter['status']) }}"
                                        aria-label="{{ __('admin_learn.actions.'.$action($chapter['status'])) }}: {{ $chapter['name'] }}" class="al-btn al-btn-sm an-focus">{{ __('admin_learn.actions.'.$action($chapter['status'])) }}</a>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    <div class="al-item-actions">
                        <a href="{{ $url }}" data-guide-action="{{ $action($item['status']) }}" class="al-btn al-btn-main an-focus">{{ __('admin_learn.actions.'.$action($item['status'])) }}</a>
                        @if ($going)
                            <a href="{{ $unitUrl($item['resume'], ['from' => 'start']) }}" data-guide-action="start_again" class="al-btn an-focus">{{ __('admin_learn.actions.start_again') }}</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="al-muted" x-show="none" x-cloak style="display: none" data-guides-empty>{{ __('admin_learn.center.none_found') }}</p>
    </div>
</x-filament-panels::page>
