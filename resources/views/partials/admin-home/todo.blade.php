{{-- To do list: one row per thing. Phone: kind pill on top, text, then full-width stacked button(s). Tablet and PC: pill, text, and the button group on the right of the same row (never wraps under). $inbox = Collection<TodoItem> (AdminTodo). First 8 rows, the rest behind an Alpine toggle. --}}
@php
    $limit = 8;
    $btn = 'group inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-console px-4 text-sm font-semibold md:w-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70';
    $btnOutline = 'border border-primary-dark bg-surface text-primary-dark dark:border-primary dark:text-primary';
    $btnFilled = 'bg-button text-white hover:brightness-110';
    $pill = 'min-w-[5.25rem] rounded-console px-2.5 py-1 text-center text-xs font-semibold';
@endphp
<section aria-labelledby="todo-heading" data-todo-list x-data="{ all: false }" class="rounded-console border border-border bg-surface dark:border-control">
    <div class="flex items-center justify-between gap-3 border-b border-border px-[1.125rem] py-3.5">
        <h2 id="todo-heading" class="text-[1.0625rem] font-bold text-text">{{ __('terms.admin_home.todo') }}</h2>
        <span class="font-mono text-[0.6875rem] tracking-[0.06em] text-body">{{ trans_choice('terms.admin_home.todo_count', $inbox->count(), ['count' => $inbox->count()]) }}</span>
    </div>

    @if ($inbox->isEmpty())
        <div data-todo-empty class="flex items-start gap-3 p-5">
            <x-tabler-icon name="circle-check" class="mt-0.5 h-6 w-6 shrink-0 text-primary-dark dark:text-primary" />
            <div class="min-w-0">
                <p class="text-lg font-semibold text-text">{{ __('terms.inbox.all_clear') }}</p>
                <p class="mt-1 text-sm text-body">{{ __('terms.inbox.all_clear_hint') }}</p>
            </div>
        </div>
    @else
        <ul class="divide-y divide-border">
            @foreach ($inbox as $item)
                @php
                    $pillClass = match ($item->kind) {
                        'application' => 'bg-primary/10 text-primary-dark dark:text-primary',
                        'cover' => 'bg-live-tint text-live',
                        default => 'bg-text/5 text-body',
                    };
                @endphp
                <li data-inbox="{{ $item->kind }}" @if ($loop->index >= $limit) x-show="all" x-cloak @endif class="flex flex-col gap-3 px-[1.125rem] py-3.5 md:flex-row md:items-center md:gap-3.5">
                    <span class="{{ $pill }} {{ $pillClass }} self-start md:self-auto">{{ __('terms.admin_home.kind.'.$item->kind) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="break-words text-[0.9375rem] font-semibold text-text">{{ $item->title }}</p>
                        @if ($item->hint)
                            <p class="break-words text-[0.8125rem] text-body">{{ $item->hint }}</p>
                        @endif
                    </div>
                    <div data-todo-actions class="flex w-full flex-col gap-2 md:w-auto md:shrink-0 md:flex-row md:items-center md:justify-end md:gap-3">
                        @if ($item->secondaryUrl)
                            <a href="{{ $item->secondaryUrl }}" class="inline-flex min-h-11 w-full items-center justify-center whitespace-nowrap rounded-console text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark md:w-auto md:px-1 dark:text-primary">{{ $item->secondaryLabel }}</a>
                        @endif
                        @if ($item->actionMethod === 'post')
                            <form method="POST" action="{{ $item->actionUrl }}" data-submit-guard class="w-full md:w-auto">
                                @csrf
                                <button type="submit" aria-label="{{ $item->actionLabel }}: {{ $item->title }}" class="{{ $btn }} {{ $item->kind === 'cover' ? $btnFilled : $btnOutline }}"><x-loading-label :loading-text="__('Saving…')">{{ $item->actionLabel }}</x-loading-label></button>
                            </form>
                        @else
                            <a href="{{ $item->actionUrl }}" aria-label="{{ $item->actionLabel }}: {{ $item->title }}" class="{{ $btn }} {{ $btnOutline }}">{{ $item->actionLabel }}</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($inbox->count() > $limit)
            <div class="border-t border-border px-[1.125rem] py-2">
                <button type="button" x-on:click="all = !all" x-bind:aria-expanded="all.toString()" aria-expanded="false" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">
                    <span x-show="!all">{{ __('terms.admin_home.show_all', ['count' => $inbox->count()]) }}</span>
                    <span x-show="all" x-cloak>{{ __('terms.admin_home.show_fewer') }}</span>
                </button>
            </div>
        @endif
    @endif
</section>
