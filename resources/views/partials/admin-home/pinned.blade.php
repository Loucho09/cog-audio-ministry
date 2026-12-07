{{-- Pinned announcement(s) for this admin's scope (design lock; V14 S6b: the page's one solid `button`-blue hero card, white text, no gradient), mono "PINNED FOR …" (full wording on PC, short below),
     title, "Seen by X of Y" (always; never "not sent") (+ " · pinned Dec 01" on PC), Edit (white pill, main action) + Unpin (white outline pill), side by side on the right from md, two equal buttons under the text on phone.
     One card only: the branch pin if there is one, otherwise the all-branches pin. No pin: a small "Pin an announcement" link.
     $pins = cards built in App\Services\AdminHome. --}}
@php
    $shownPin = $pins->firstWhere('global', false) ?? $pins->first();
    $pinBtn = 'inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-full px-5 text-sm font-semibold transition-colors duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button md:w-auto';
    $label = 'font-mono text-[0.6875rem] font-medium tracking-[0.08em] text-white';
@endphp
@forelse (array_filter([$shownPin]) as $pin)
    <section aria-label="{{ __('Pinned') }}" data-pinned="{{ $pin['id'] }}" data-enter class="flex flex-col gap-3 rounded-card bg-button p-5 text-white shadow-card md:flex-row md:items-center md:gap-6 md:p-6">
        <div class="flex min-w-0 flex-1 flex-col gap-1.5">
            @if ($pin['global'])
                <p class="{{ $label }}">{{ __('terms.admin_home.pinned_global') }}</p>
            @else
                <p class="{{ $label }} xl:hidden">{{ __('terms.admin_home.pinned_for_short', ['where' => $pin['where']]) }}</p>
                <p class="hidden {{ $label }} xl:block">{{ __('terms.admin_home.pinned_for', ['where' => $pin['where']]) }}</p>
            @endif
            <h2 class="break-words text-xl font-bold leading-tight text-white md:text-2xl">{{ $pin['title'] }}</h2>
            <p class="break-words text-[0.9375rem] text-white/90">{{ __('terms.admin_home.seen_by', ['seen' => $pin['seen']->seen, 'total' => $pin['seen']->total]) }}@if ($pin['date'])<span class="hidden xl:inline">{{ __('terms.admin_home.pinned_on', ['date' => $pin['date']]) }}</span>@endif</p>
        </div>
        @if ($pin['canManage'])
        <div data-pin-actions class="grid grid-cols-2 gap-2 md:flex md:shrink-0">
            <a href="{{ $pin['editUrl'] }}" class="{{ $pinBtn }} bg-white font-bold text-button hover:bg-white/90">{{ __('terms.admin_home.edit') }}</a>
            <form method="POST" action="{{ $pin['unpinUrl'] }}" data-submit-guard class="w-full md:w-auto">
                @csrf
                <button type="submit" aria-label="{{ __('terms.admin_home.unpin') }}: {{ $pin['title'] }}" class="group {{ $pinBtn }} border border-white/70 text-white hover:bg-white/10 disabled:cursor-wait disabled:opacity-70"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.admin_home.unpin') }}</x-loading-label></button>
            </form>
        </div>
        @endif
    </section>
@empty
    <a href="{{ $links['announcements'] }}" data-pin-one data-enter class="inline-flex min-h-11 items-center self-start text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">{{ __('terms.admin_home.pin_one') }}</a>
@endforelse
