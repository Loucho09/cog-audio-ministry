{{-- Pinned announcement(s) from the member's admin. Members cannot close a branch pin; a private message (for this member only, listed first)
     has "Got it", which unpins it. $home->pinned = list of cards. Tablet and PC: full width, "Read more" on the right. --}}
@foreach ($home->pinned as $pin)
    <section aria-label="{{ $pin['private'] ?? false ? __('terms.home.private_aria') : __('Pinned') }}" x-data="{ open: false }" data-pinned="{{ $pin['id'] }}" class="flex flex-col gap-1.5 rounded-console border border-primary/30 bg-primary/10 px-4 py-3.5 md:flex-row md:items-center md:gap-6 md:px-6 md:py-4">
        <div class="flex min-w-0 flex-1 flex-col gap-1.5">
            <div class="flex items-center justify-between gap-3">
                <span class="font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark dark:text-primary">{{ ($pin['private'] ?? false) ? __('terms.home.private_label') : __('terms.home.pinned_label') }}</span>
                <span class="shrink-0 font-mono text-[0.6875rem] uppercase text-body">{{ $pin['date'] }}</span>
            </div>
            <h2 class="break-words text-base font-bold text-text md:text-lg">{{ $pin['title'] }}</h2>
            <p x-show="!open" class="break-words text-sm leading-snug text-body">{{ $pin['excerpt'] }}</p>
            @if ($pin['truncated'])
                <p x-show="open" x-cloak class="break-words text-sm leading-snug text-body">{!! nl2br(e($pin['body'])) !!}</p>
            @endif
        </div>
        @if ($pin['truncated'])
            <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-expanded="false" class="inline-flex min-h-11 items-center self-start text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark md:shrink-0 md:self-center md:rounded-console md:border md:border-primary/50 md:bg-surface md:px-4 dark:text-primary">
                <span x-show="!open">{{ __('terms.home.read_more') }}</span>
                <span x-show="open" x-cloak>{{ __('terms.home.read_less') }}</span>
            </button>
        @endif
        @if ($pin['dismissUrl'] ?? null)
            <form method="POST" action="{{ $pin['dismissUrl'] }}" data-submit-guard class="md:shrink-0">
                @csrf
                <button type="submit" aria-label="{{ __('terms.todo.got_it') }}: {{ $pin['title'] }}" class="group inline-flex min-h-11 items-center rounded-console border border-control bg-surface px-4 text-sm font-semibold text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.todo.got_it') }}</x-loading-label></button>
            </form>
        @elseif ($pin['readUrl'])
            <form method="POST" action="{{ $pin['readUrl'] }}" data-submit-guard class="md:shrink-0">
                @csrf
                <button type="submit" aria-label="{{ __('terms.todo.got_it') }}: {{ $pin['title'] }}" class="group inline-flex min-h-11 items-center rounded-console border border-control bg-surface px-4 text-sm font-semibold text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.todo.got_it') }}</x-loading-label></button>
            </form>
        @endif
    </section>
@endforeach
