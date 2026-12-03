{{-- "Other announcements": live, not pinned. "Got it" shows only when the member has the unread notification for the post. --}}
<section aria-labelledby="announcements-heading" class="flex flex-col gap-2.5">
    <h2 id="announcements-heading" class="text-lg font-bold text-text">{{ __('terms.home.other_announcements') }}</h2>

    @forelse ($home->announcements as $post)
        <article x-data="{ open: false }" data-announcement="{{ $post['id'] }}" class="flex flex-col gap-2 rounded-console border border-border bg-surface p-4">
            <div class="flex items-start justify-between gap-3">
                <h3 class="min-w-0 break-words text-base font-semibold text-text">{{ $post['title'] }}</h3>
                <span class="shrink-0 font-mono text-[0.6875rem] uppercase text-body">{{ $post['date'] }}</span>
            </div>
            <p x-show="!open" class="break-words text-[0.9375rem] leading-normal text-body">{{ $post['excerpt'] }}</p>
            @if ($post['truncated'])
                <p x-show="open" x-cloak class="break-words text-[0.9375rem] leading-normal text-body">{!! nl2br(e($post['body'])) !!}</p>
            @endif
            <div class="flex flex-wrap items-center gap-x-4">
                @if ($post['truncated'])
                    <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-expanded="false" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">
                        <span x-show="!open">{{ __('terms.home.read_more') }}</span>
                        <span x-show="open" x-cloak>{{ __('terms.home.read_less') }}</span>
                    </button>
                @endif
                @if ($post['readUrl'])
                    <form method="POST" action="{{ $post['readUrl'] }}" data-submit-guard>
                        @csrf
                        <button type="submit" aria-label="{{ __('terms.todo.got_it') }}: {{ $post['title'] }}" class="group inline-flex min-h-11 items-center rounded-console border border-control bg-surface px-4 text-sm font-semibold text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.todo.got_it') }}</x-loading-label></button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <p class="rounded-console border border-border bg-surface p-4 text-sm text-body">{{ __('terms.home.no_announcements') }}</p>
    @endforelse
</section>
