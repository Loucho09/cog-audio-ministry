{{-- To do: one row per thing (blue ring icon per kind, title, sub line, one button). All row buttons have the same size; only Approve is filled.
     Wording per size comes from TodoItem::text() (AdminTodo fills the shorter tablet / phone lines). The kind is also a word for screen readers.
     $inbox = Collection<TodoItem>. First 8 rows, the rest behind an Alpine toggle. --}}
@php
    $limit = 8;
    $icons = ['application' => 'heroicon-o-user', 'cover' => 'heroicon-o-arrows-right-left', 'empty-spots' => 'heroicon-o-calendar', 'gear' => 'heroicon-o-microphone'];
    $sizes = ['phone' => 'md:hidden', 'tablet' => 'hidden md:block xl:hidden', 'pc' => 'hidden xl:block'];
@endphp
<section aria-labelledby="todo-heading" data-todo-list data-enter x-data="{ all: false }" class="ov-card ov-half">
    <div class="ov-card-head">
        <h2 id="todo-heading" class="ov-title">{{ __('terms.admin_home.todo') }}</h2>
        <span class="ov-note">{{ trans_choice('terms.admin_home.todo_count', $inbox->count(), ['count' => $inbox->count()]) }}</span>
    </div>

    @if ($inbox->isEmpty())
        <p data-todo-empty class="ov-empty">{{ __('terms.admin_home.todo_empty') }}</p>
    @else
        <ul class="ov-rows ov-rows-lined">
            @foreach ($inbox as $item)
                @php
                    $phoneAction = $item->text('phone', 'action');
                    $btn = 'group ov-btn ov-row-btn'.($item->kind === 'cover' ? ' ov-btn-main' : '');
                @endphp
                <li data-inbox="{{ $item->kind }}" @if ($loop->index >= $limit) x-show="all" x-cloak @endif class="ov-row">
                    @include('partials.admin-home.ring', ['name' => $icons[$item->kind] ?? 'heroicon-o-check'])
                    <div class="ov-row-text">
                        <span class="sr-only">{{ __('terms.admin_home.kind.'.$item->kind) }}:</span>
                        @foreach ($sizes as $size => $show)
                            <p class="{{ $show }} ov-row-title">{{ $item->text($size, 'title') }}</p>
                            @if ($item->text($size, 'hint'))
                                <p class="{{ $show }} ov-row-hint">{{ $item->text($size, 'hint') }}</p>
                            @endif
                        @endforeach
                    </div>
                    <div data-todo-actions class="ov-row-action">
                        @if ($item->actionMethod === 'post')
                            <form method="POST" action="{{ $item->actionUrl }}" data-submit-guard>
                                @csrf
                                <button type="submit" aria-label="{{ $item->actionLabel }}: {{ $item->title }}" class="{{ $btn }}"><x-loading-label :loading-text="__('Saving…')">{{ $item->actionLabel }}</x-loading-label></button>
                            </form>
                        @else
                            <a href="{{ $item->actionUrl }}" title="{{ $item->actionLabel }}: {{ $item->title }}" class="{{ $btn }}">
                                @if ($phoneAction !== $item->actionLabel)
                                    <span class="md:hidden">{{ $phoneAction }}</span><span class="hidden md:inline">{{ $item->actionLabel }}</span>
                                @else
                                    {{ $item->actionLabel }}
                                @endif
                            </a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($inbox->count() > $limit)
            @include('partials.admin-home.show-all', ['count' => $inbox->count()])
        @endif
    @endif
</section>
