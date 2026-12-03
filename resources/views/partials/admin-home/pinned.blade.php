{{-- Pinned announcement(s) for this admin's scope, full width. $pins = cards built in DashboardController (title, seen count, edit and unpin urls). --}}
@foreach ($pins as $pin)
    <section aria-label="{{ __('Pinned') }}" data-pinned="{{ $pin['id'] }}" class="flex flex-col gap-3 rounded-console border border-primary/30 bg-primary/10 px-5 py-4 md:flex-row md:items-center md:gap-6">
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <p class="font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark dark:text-primary">{{ __('terms.admin_home.pinned_for', ['where' => $pin['where']]) }}</p>
            <h2 class="break-words text-[1.0625rem] font-bold text-text">{{ $pin['title'] }}</h2>
            <p class="break-words text-sm text-body">{{ $pin['excerpt'] }}</p>
            <p class="font-mono text-xs text-body">
                @if ($pin['seen'])
                    {{ __('terms.admin_home.seen_by', ['seen' => $pin['seen']->seen, 'total' => $pin['seen']->total, 'date' => $pin['date']]) }}
                @else
                    {{ __('terms.admin_home.not_sent', ['date' => $pin['date']]) }}
                @endif
            </p>
        </div>
        {{-- Phone: Edit and Unpin share the row at full width each; md+: compact buttons side by side. --}}
        <div class="grid grid-cols-2 gap-2 md:flex">
            <a href="{{ $pin['editUrl'] }}" class="inline-flex min-h-11 items-center justify-center rounded-console border border-primary/50 bg-surface px-4 text-sm font-semibold text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">{{ __('terms.admin_home.edit') }}</a>
            <form method="POST" action="{{ $pin['unpinUrl'] }}" data-submit-guard class="w-full md:w-auto">
                @csrf
                <button type="submit" aria-label="{{ __('terms.admin_home.unpin') }}: {{ $pin['title'] }}" class="group inline-flex min-h-11 w-full items-center justify-center rounded-console border border-primary/50 bg-surface px-4 text-sm font-semibold text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70 md:w-auto dark:text-primary"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.admin_home.unpin') }}</x-loading-label></button>
            </form>
        </div>
    </section>
@endforeach
