{{-- To do list (design lock). One card: "To do" + mono "N ITEMS", then one row per thing: tag pill, title, sub line, one button.
     Phone: pill on top, then text left and the button right. Tablet and PC: pill in a fixed column, text, button, one line.
     Wording per size comes from TodoItem::text() (AdminTodo fills the shorter tablet/phone lines). Only Approve is filled.
     $inbox = Collection<TodoItem>. First 8 rows, the rest behind an Alpine toggle. V14 (S6b): 16px card, pill tags and pill buttons. --}}
@php
    $limit = 8;
    $btn = 'group inline-flex min-h-11 items-center justify-center whitespace-nowrap rounded-full px-4 text-sm font-semibold transition-colors duration-fast md:px-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70';
    $styles = [
        'primary' => 'border border-primary bg-surface text-primary-dark hover:bg-primary/5 dark:text-primary',
        'filled' => 'bg-button text-white hover:brightness-110',
        'grey' => 'border border-control bg-surface text-text hover:bg-text/5',
    ];
    $sizes = ['phone' => 'md:hidden', 'tablet' => 'hidden md:block xl:hidden', 'pc' => 'hidden xl:block'];
@endphp
<section aria-labelledby="todo-heading" data-todo-list x-data="{ all: false }" class="min-w-0 rounded-card border border-border bg-surface shadow-card xl:flex-[3_1_0%] dark:border-control">
    <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 md:px-6 dark:border-control">
        <h2 id="todo-heading" class="text-lg font-bold text-text">{{ __('terms.admin_home.todo') }}</h2>
        <span class="font-mono text-[0.6875rem] font-medium tracking-[0.08em] text-muted">{{ trans_choice('terms.admin_home.todo_count', $inbox->count(), ['count' => $inbox->count()]) }}</span>
    </div>

    @if ($inbox->isEmpty())
        <p data-todo-empty class="px-5 py-5 text-[0.9375rem] text-body md:px-6">{{ __('terms.admin_home.todo_empty') }}</p>
    @else
        <ul class="divide-y divide-text/5">
            @foreach ($inbox as $item)
                @php
                    $pillClass = match ($item->kind) {
                        'application' => 'bg-primary/10 text-primary-dark dark:text-primary',
                        'cover', 'empty-spots' => 'bg-warn-tint text-warn',
                        default => 'bg-text/5 text-body',
                    };
                    $style = match (true) {
                        $item->kind === 'cover' => $styles['filled'],
                        $item->kind === 'gear' => $styles['grey'],
                        default => $styles['primary'],
                    };
                    $phoneAction = $item->text('phone', 'action');
                @endphp
                <li data-inbox="{{ $item->kind }}" @if ($loop->index >= $limit) x-show="all" x-cloak @endif class="flex flex-col gap-2.5 px-5 py-4 md:flex-row md:items-center md:gap-3 md:px-6 xl:gap-4">
                    <span class="self-start rounded-full px-2.5 py-1 text-xs font-semibold md:w-[5.75rem] md:shrink-0 md:self-auto md:py-[0.3125rem] md:text-center xl:w-auto xl:min-w-[5.25rem] xl:px-2.5 {{ $pillClass }}">{{ __('terms.admin_home.kind.'.$item->kind) }}</span>
                    <div class="flex items-center justify-between gap-2.5 md:contents">
                        <div class="flex min-w-0 flex-col gap-0.5 md:flex-1">
                            @foreach ($sizes as $size => $show)
                                <p class="{{ $show }} break-words text-[0.9375rem] font-semibold text-text">{{ $item->text($size, 'title') }}</p>
                                @if ($item->text($size, 'hint'))
                                    <p class="{{ $show }} break-words text-[0.8125rem] text-body">{{ $item->text($size, 'hint') }}</p>
                                @endif
                            @endforeach
                        </div>
                        <div data-todo-actions class="shrink-0">
                            @if ($item->actionMethod === 'post')
                                <form method="POST" action="{{ $item->actionUrl }}" data-submit-guard>
                                    @csrf
                                    <button type="submit" aria-label="{{ $item->actionLabel }}: {{ $item->title }}" class="{{ $btn }} {{ $style }}"><x-loading-label :loading-text="__('Saving…')">{{ $item->actionLabel }}</x-loading-label></button>
                                </form>
                            @else
                                <a href="{{ $item->actionUrl }}" title="{{ $item->actionLabel }}: {{ $item->title }}" class="{{ $btn }} {{ $style }}">
                                    @if ($phoneAction !== $item->actionLabel)
                                        <span class="md:hidden">{{ $phoneAction }}</span><span class="hidden md:inline">{{ $item->actionLabel }}</span>
                                    @else
                                        {{ $item->actionLabel }}
                                    @endif
                                </a>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($inbox->count() > $limit)
            <div class="border-t border-border px-5 py-2 md:px-6 dark:border-control">
                <button type="button" x-on:click="all = !all" x-bind:aria-expanded="all.toString()" aria-expanded="false" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">
                    <span x-show="!all">{{ __('terms.admin_home.show_all', ['count' => $inbox->count()]) }}</span>
                    <span x-show="all" x-cloak>{{ __('terms.admin_home.show_fewer') }}</span>
                </button>
            </div>
        @endif
    @endif
</section>
