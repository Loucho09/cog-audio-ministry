{{-- V14: solid button-blue hero card (no gradient), white text, on top of the page.
     Pinned announcement(s) from the member's admin. Members cannot close a branch pin; a private message (for this member only, listed first)
     has "Got it", which unpins it. $home->pinned = list of cards. Tablet and PC: full width, "Read more" on the right. --}}
@foreach ($home->pinned as $pin)
    <section aria-label="{{ $pin['private'] ?? false ? __('terms.home.private_aria') : __('Pinned') }}" x-data="{ open: false }" data-pinned="{{ $pin['id'] }}" data-enter class="flex flex-col gap-3 rounded-card bg-button p-5 text-white shadow-card md:flex-row md:items-center md:gap-6 md:p-6">
        <div class="flex min-w-0 flex-1 flex-col gap-1.5">
            <div class="flex items-center justify-between gap-3">
                <span class="font-mono text-[0.6875rem] font-medium tracking-[0.08em] text-white">{{ ($pin['private'] ?? false) ? __('terms.home.private_label') : __('terms.home.pinned_label') }}</span>
                <span class="shrink-0 font-mono text-[0.6875rem] uppercase text-white/90">{{ $pin['date'] }}</span>
            </div>
            <h2 class="break-words text-xl font-bold leading-tight text-white md:text-2xl">{{ $pin['title'] }}</h2>
            <p x-show="!open" class="break-words text-[0.9375rem] leading-snug text-white/90">{{ $pin['excerpt'] }}</p>
            @if ($pin['truncated'])
                <p x-show="open" x-cloak class="break-words text-[0.9375rem] leading-snug text-white/90">{!! nl2br(e($pin['body'])) !!}</p>
            @endif
        </div>
        @if ($pin['truncated'])
            <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-expanded="false" class="inline-flex min-h-11 items-center self-start rounded-full border border-white/70 px-4 text-sm font-semibold text-white hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button md:shrink-0 md:self-center">
                <span x-show="!open">{{ __('terms.home.read_more') }}</span>
                <span x-show="open" x-cloak>{{ __('terms.home.read_less') }}</span>
            </button>
        @endif
        @if ($pin['dismissUrl'] ?? null)
            <form method="POST" action="{{ $pin['dismissUrl'] }}" data-submit-guard class="md:shrink-0">
                @csrf
                <button type="submit" aria-label="{{ __('terms.todo.got_it') }}: {{ $pin['title'] }}" class="group inline-flex min-h-11 items-center rounded-full bg-white px-5 text-sm font-bold text-button focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button disabled:cursor-wait disabled:opacity-70"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.todo.got_it') }}</x-loading-label></button>
            </form>
        @elseif ($pin['readUrl'])
            <form method="POST" action="{{ $pin['readUrl'] }}" data-submit-guard class="md:shrink-0">
                @csrf
                <button type="submit" aria-label="{{ __('terms.todo.got_it') }}: {{ $pin['title'] }}" class="group inline-flex min-h-11 items-center rounded-full bg-white px-5 text-sm font-bold text-button focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-button disabled:cursor-wait disabled:opacity-70"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.todo.got_it') }}</x-loading-label></button>
            </form>
        @endif
    </section>
@endforeach
