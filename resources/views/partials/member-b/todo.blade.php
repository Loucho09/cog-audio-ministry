{{-- "What to do now": the first thing that needs the member, big buttons. All mapping is in App\Support\MemberHome. --}}
<section aria-label="{{ __('terms.todo.heading') }}" data-todo-now @if ($home->current) data-todo="{{ $home->current['kind'] }}" @endif class="flex flex-col gap-3 rounded-console bg-button p-5 text-white">
    @if ($home->current === null)
        <h1 class="text-2xl font-bold leading-tight">{{ __('terms.todo.all_set') }}</h1>
        <p class="text-[0.9375rem] leading-snug text-white/90">{{ __('terms.todo.all_set_hint') }}</p>
    @else
        @php $current = $home->current; @endphp
        <p class="text-sm text-white/90">{{ __('terms.home.count', ['count' => $home->actionCount]) }}</p>
        <h1 class="break-words text-2xl font-bold leading-tight">{{ $current['title'] }}</h1>
        @if ($current['meta'])
            <p class="break-words text-[0.9375rem] leading-snug text-white/90">{{ $current['meta'] }}</p>
        @endif
        @if ($current['hint'])
            <p class="break-words text-[0.9375rem] leading-snug text-white/90">{{ $current['hint'] }}</p>
        @endif

        <div class="mt-1 flex gap-2.5">
            @if ($current['primary']['method'] === 'post')
                <form method="POST" action="{{ $current['primary']['url'] }}" data-submit-guard class="flex min-w-0 flex-1">
                    @csrf
                    <button type="submit" aria-label="{{ $current['primary']['label'] }}: {{ $current['title'] }}" class="inline-flex min-h-[3.25rem] w-full items-center justify-center rounded-console bg-white px-3 text-base font-bold text-button focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button disabled:cursor-wait disabled:opacity-70">{{ $current['primary']['label'] }}</button>
                </form>
            @else
                <a href="{{ $current['primary']['url'] }}" aria-label="{{ $current['primary']['label'] }}: {{ $current['title'] }}" class="inline-flex min-h-[3.25rem] min-w-0 flex-1 items-center justify-center rounded-console bg-white px-3 text-center text-base font-bold text-button focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button">{{ $current['primary']['label'] }}</a>
            @endif
            @if ($current['secondary'])
                <a href="{{ $current['secondary']['url'] }}" aria-label="{{ $current['secondary']['label'] }}: {{ $current['title'] }}" class="inline-flex min-h-[3.25rem] min-w-0 flex-1 items-center justify-center rounded-console border border-white/70 px-3 text-center text-base font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button">{{ $current['secondary']['label'] }}</a>
            @endif
        </div>

        <p class="break-words font-mono text-xs uppercase text-white/90">
            {{ __('terms.home.position', ['position' => 1, 'total' => $home->actionCount]) }}@if ($home->nextTitle) · {{ __('terms.home.next', ['title' => $home->nextTitle]) }}@endif
        </p>
    @endif
</section>
