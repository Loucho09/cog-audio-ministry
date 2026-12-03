{{-- Pinned announcement(s) from the member's admin. Members cannot close it. $home->pinned = list of cards. --}}
@foreach ($home->pinned as $pin)
    <section aria-label="{{ __('Pinned') }}" x-data="{ open: false }" data-pinned="{{ $pin['id'] }}" class="flex flex-col gap-1.5 rounded-console border border-primary/30 bg-primary/10 px-4 py-3.5">
        <div class="flex items-center justify-between gap-3">
            <span class="font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark dark:text-primary">{{ __('terms.home.pinned_label') }}</span>
            <span class="shrink-0 font-mono text-[0.6875rem] uppercase text-body">{{ $pin['date'] }}</span>
        </div>
        <h2 class="break-words text-base font-bold text-text">{{ $pin['title'] }}</h2>
        <p x-show="!open" class="break-words text-sm leading-snug text-body">{{ $pin['excerpt'] }}</p>
        @if ($pin['truncated'])
            <p x-show="open" x-cloak class="break-words text-sm leading-snug text-body">{!! nl2br(e($pin['body'])) !!}</p>
            <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-expanded="false" class="inline-flex min-h-11 items-center self-start text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">
                <span x-show="!open">{{ __('terms.home.read_more') }}</span>
                <span x-show="open" x-cloak>{{ __('terms.home.read_less') }}</span>
            </button>
        @endif
    </section>
@endforeach
