{{-- Pinned announcement(s) for this admin's scope (design lock): light blue card, mono "PINNED FOR …" (full wording on PC, short below),
     title, "Seen by X of Y" (always; never "not sent") (+ " · pinned Dec 01" on PC), Edit + Unpin (side by side on the right from md, two equal buttons under the text on phone).
     One card only: the branch pin if there is one, otherwise the all-branches pin. No pin: a small "Pin an announcement" link.
     $pins = cards built in App\Services\AdminHome. --}}
@php
    $shownPin = $pins->firstWhere('global', false) ?? $pins->first();
    $pinBtn = 'inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-console border border-primary/50 bg-surface px-4 text-sm font-semibold text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark md:w-auto dark:text-primary';
@endphp
@forelse (array_filter([$shownPin]) as $pin)
    <section aria-label="{{ __('Pinned') }}" data-pinned="{{ $pin['id'] }}" class="flex flex-col gap-1.5 rounded-console border border-primary/25 bg-primary/[0.06] p-3.5 md:flex-row md:items-center md:gap-3.5 md:p-4 xl:gap-4 xl:px-5 dark:bg-primary/[0.12]">
        <div class="flex min-w-0 flex-1 flex-col gap-1.5 md:gap-1">
            @if ($pin['global'])
                <p class="font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark dark:text-primary">{{ __('terms.admin_home.pinned_global') }}</p>
            @else
                <p class="font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark xl:hidden dark:text-primary">{{ __('terms.admin_home.pinned_for_short', ['where' => $pin['where']]) }}</p>
                <p class="hidden font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark xl:block dark:text-primary">{{ __('terms.admin_home.pinned_for', ['where' => $pin['where']]) }}</p>
            @endif
            <h2 class="break-words text-base font-bold text-text xl:text-[1.0625rem]">{{ $pin['title'] }}</h2>
            <p class="break-words text-[0.8125rem] text-body">{{ __('terms.admin_home.seen_by', ['seen' => $pin['seen']->seen, 'total' => $pin['seen']->total]) }}@if ($pin['date'])<span class="hidden xl:inline">{{ __('terms.admin_home.pinned_on', ['date' => $pin['date']]) }}</span>@endif</p>
        </div>
        @if ($pin['canManage'])
        <div data-pin-actions class="grid grid-cols-2 gap-2 md:flex md:shrink-0">
            <a href="{{ $pin['editUrl'] }}" class="{{ $pinBtn }}">{{ __('terms.admin_home.edit') }}</a>
            <form method="POST" action="{{ $pin['unpinUrl'] }}" data-submit-guard class="w-full md:w-auto">
                @csrf
                <button type="submit" aria-label="{{ __('terms.admin_home.unpin') }}: {{ $pin['title'] }}" class="group {{ $pinBtn }} disabled:cursor-wait disabled:opacity-70"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.admin_home.unpin') }}</x-loading-label></button>
            </form>
        </div>
        @endif
    </section>
@empty
    <a href="{{ $links['announcements'] }}" data-pin-one class="inline-flex min-h-11 items-center self-start text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">{{ __('terms.admin_home.pin_one') }}</a>
@endforelse
