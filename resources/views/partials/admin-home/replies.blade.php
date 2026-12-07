{{-- Duty replies to chase (AdminTodo::replies): "No answer yet" and "Can't" in the next 2 weeks, soonest first.
     One row per duty: pill, member + duty, date + service + time, then Email (mailto, grey) and Send message (blue outline,
     opens a prefilled private message). Phone: pill on top, text, two buttons side by side. Tablet and PC: one line.
     Hidden when there is nothing to chase (the To do card already says when the admin is all caught up).
     $replies = Collection<TodoItem>. First 6 rows, the rest behind an Alpine toggle. V14 (S6b): 16px card, pill tags and pill buttons. --}}
@php
    $limit = 6;
    $btn = 'inline-flex min-h-11 flex-1 items-center justify-center whitespace-nowrap rounded-full px-4 text-sm font-semibold transition-colors duration-fast md:flex-none md:px-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
@endphp
@if ($replies->isNotEmpty())
    <section aria-labelledby="replies-heading" data-replies x-data="{ all: false }" data-enter class="min-w-0 rounded-card border border-border bg-surface shadow-card dark:border-control">
        <div class="flex flex-col gap-0.5 border-b border-border px-5 py-4 md:px-6 dark:border-control">
            <div class="flex items-center justify-between gap-3">
                <h2 id="replies-heading" class="text-lg font-bold text-text">{{ __('terms.admin_home.replies') }}</h2>
                <span class="font-mono text-[0.6875rem] font-medium tracking-[0.08em] text-muted">{{ trans_choice('terms.admin_home.replies_count', $replies->count(), ['count' => $replies->count()]) }}</span>
            </div>
            <p class="text-[0.8125rem] text-body">{{ __('terms.admin_home.replies_hint') }}</p>
        </div>

        <ul class="divide-y divide-text/5">
            @foreach ($replies as $item)
                @php
                    $pillClass = $item->kind === 'duty-declined' ? 'bg-accent/10 text-accent-text' : 'bg-text/5 text-body';
                @endphp
                <li data-reply="{{ $item->kind }}" @if ($loop->index >= $limit) x-show="all" x-cloak @endif class="flex flex-col gap-2.5 px-5 py-4 md:flex-row md:items-center md:gap-3 md:px-6 xl:gap-4">
                    <span class="self-start rounded-full px-2.5 py-1 text-xs font-semibold md:w-[6.75rem] md:shrink-0 md:self-auto md:py-[0.3125rem] md:text-center {{ $pillClass }}">{{ __('terms.admin_home.kind.'.$item->kind) }}</span>
                    <div class="flex min-w-0 flex-col gap-0.5 md:flex-1">
                        <p class="md:hidden break-words text-[0.9375rem] font-semibold text-text">{{ $item->text('phone', 'title') }}</p>
                        <p class="hidden md:block break-words text-[0.9375rem] font-semibold text-text">{{ $item->title }}</p>
                        <p class="md:hidden font-mono text-[0.8125rem] text-body">{{ $item->text('phone', 'hint') }}</p>
                        <p class="hidden md:block break-words text-[0.8125rem] text-body">{{ $item->hint }}</p>
                        @if ($item->contact)
                            <p class="hidden break-all font-mono text-xs text-body xl:block">{{ $item->contact }}</p>
                        @endif
                    </div>
                    <div data-reply-actions class="flex gap-2 md:shrink-0">
                        @if ($item->contact)
                            <a href="mailto:{{ $item->contact }}" aria-label="{{ __('terms.admin_home.email_aria', ['name' => $item->title]) }}" class="{{ $btn }} border border-control bg-surface text-text hover:bg-text/5">{{ __('terms.admin_home.email') }}</a>
                        @endif
                        <a href="{{ $item->messageUrl }}" aria-label="{{ __('terms.admin_home.send_message_aria', ['name' => $item->title]) }}" class="{{ $btn }} border border-primary bg-surface text-primary-dark hover:bg-primary/5 dark:text-primary">{{ $item->actionLabel }}</a>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($replies->count() > $limit)
            <div class="border-t border-border px-5 py-2 md:px-6 dark:border-control">
                <button type="button" x-on:click="all = !all" x-bind:aria-expanded="all.toString()" aria-expanded="false" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">
                    <span x-show="!all">{{ __('terms.admin_home.show_all', ['count' => $replies->count()]) }}</span>
                    <span x-show="all" x-cloak>{{ __('terms.admin_home.show_fewer') }}</span>
                </button>
            </div>
        @endif
    </section>
@endif
