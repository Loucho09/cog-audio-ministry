{{-- "What to do now": the first thing that needs the member, big buttons. All mapping is in App\Support\MemberHome.
     Phone: stacked. Tablet (md): text left, buttons stacked on the right. PC (lg+): text, then the buttons in a row; the count line is shown in the PC header instead. --}}
<section aria-label="{{ __('terms.todo.heading') }}" data-todo-now @if ($home->current) data-todo="{{ $home->current['kind'] }}" @endif class="flex flex-col gap-3 rounded-console bg-button p-5 text-white md:flex-row md:items-center md:gap-6 md:p-6 lg:flex-col lg:items-stretch">
    @if ($home->current === null)
        <div class="flex min-w-0 flex-col gap-3 md:flex-1">
            <h2 class="text-2xl font-bold leading-tight">{{ __('terms.todo.all_set') }}</h2>
            <p class="text-[0.9375rem] leading-snug text-white/90">{{ __('terms.todo.all_set_hint') }}</p>
        </div>
    @else
        @php $current = $home->current; @endphp
        <div class="flex min-w-0 flex-col gap-3 md:flex-1">
            <p class="text-sm text-white/90 lg:hidden">{{ __('terms.home.count', ['count' => $home->actionCount]) }}</p>
            <h2 class="break-words text-2xl font-bold leading-tight">{{ $current['title'] }}</h2>
            @if ($current['meta'])
                <p class="break-words text-[0.9375rem] leading-snug text-white/90">{{ $current['meta'] }}</p>
            @endif
            @if ($current['hint'])
                <p class="break-words text-[0.9375rem] leading-snug text-white/90">{{ $current['hint'] }}</p>
            @endif
        </div>

        <div class="flex flex-col gap-3 md:w-[12.5rem] md:shrink-0 lg:w-auto">
            <div class="flex gap-2.5 md:flex-col">
                @if ($current['primary']['method'] === 'post')
                    <form method="POST" action="{{ $current['primary']['url'] }}" data-submit-guard class="flex min-w-0 flex-1 md:flex-none">
                        @csrf
                        <button type="submit" aria-label="{{ $current['primary']['label'] }}: {{ $current['title'] }}" class="group inline-flex min-h-[3.25rem] w-full items-center justify-center rounded-console bg-white px-3 text-base font-bold text-button focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button disabled:cursor-wait disabled:opacity-70">
                            <x-loading-label :loading-text="__('Saving…')">{{ $current['primary']['label'] }}</x-loading-label>
                        </button>
                    </form>
                @else
                    <a href="{{ $current['primary']['url'] }}" aria-label="{{ $current['primary']['label'] }}: {{ $current['title'] }}" class="inline-flex min-h-[3.25rem] min-w-0 flex-1 items-center justify-center rounded-console bg-white px-3 text-center text-base font-bold text-button focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button md:flex-none">{{ $current['primary']['label'] }}</a>
                @endif
                @if ($current['secondary'])
                    <a href="{{ $current['secondary']['url'] }}" aria-label="{{ $current['secondary']['label'] }}: {{ $current['title'] }}" class="inline-flex min-h-[3.25rem] min-w-0 flex-1 items-center justify-center rounded-console border border-white/70 px-3 text-center text-base font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button md:flex-none">{{ $current['secondary']['label'] }}</a>
                @endif
            </div>

            <p class="break-words font-mono text-xs uppercase text-white/90">
                {{ __('terms.home.position', ['position' => 1, 'total' => $home->actionCount]) }}@if ($home->nextTitle) · @if ($home->nextDate){{ __('terms.home.next_dated', ['title' => $home->nextTitle, 'date' => $home->nextDate]) }}@else{{ __('terms.home.next', ['title' => $home->nextTitle]) }}@endif @endif
            </p>
        </div>
    @endif
</section>
