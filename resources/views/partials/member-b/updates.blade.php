{{-- Cover results the member has not read yet (approved / not approved), each with "Got it". Hidden when there are none. --}}
@if ($home->updates->isNotEmpty())
    <section aria-labelledby="updates-heading" data-updates class="flex flex-col gap-2.5">
        <h2 id="updates-heading" class="text-lg font-bold text-text">{{ __('terms.home.updates') }}</h2>
        @foreach ($home->updates as $item)
            <article class="flex flex-col gap-2 rounded-console border border-border bg-surface p-4">
                <p class="font-mono text-[0.6875rem] uppercase text-body">{{ $item->status }}</p>
                <h3 class="break-words text-base font-semibold text-text">{{ $item->title }}</h3>
                @if ($item->hint)
                    <p class="break-words text-[0.9375rem] leading-normal text-body">{{ $item->hint }}</p>
                @endif
                <form method="POST" action="{{ $item->actionUrl }}" data-submit-guard>
                    @csrf
                    <button type="submit" aria-label="{{ $item->actionLabel }}: {{ $item->title }}" class="group inline-flex min-h-11 items-center rounded-console border border-control bg-surface px-4 text-sm font-semibold text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70"><x-loading-label :loading-text="__('Saving…')">{{ $item->actionLabel }}</x-loading-label></button>
                </form>
            </article>
        @endforeach
    </section>
@endif
