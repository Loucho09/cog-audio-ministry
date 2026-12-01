{{-- "What do I need to do?": one card per thing, one main button each. $todo = Collection<TodoItem> from App\Services\MemberTodo. --}}
<section data-reveal aria-labelledby="todo-heading">
    <p class="t-label">{{ __('To do') }}</p>
    <h2 id="todo-heading" class="mt-1 text-2xl font-bold tracking-tight text-text">{{ __('terms.todo.heading') }}</h2>

    @if ($todo->isEmpty())
        <div class="mt-4 flex items-start gap-3 rounded-console border border-border bg-surface p-4 sm:p-5">
            <x-tabler-icon name="circle-check" class="mt-0.5 h-6 w-6 shrink-0 text-primary-dark dark:text-primary" />
            <div class="min-w-0">
                <p class="text-lg font-semibold text-text">{{ __('terms.todo.all_set') }}</p>
                <p class="mt-1 text-sm text-text">{{ __('terms.todo.all_set_hint') }}</p>
            </div>
        </div>
    @else
        <ul class="mt-4 grid gap-4 lg:grid-cols-2">
            @foreach ($todo as $item)
                <li class="min-w-0" data-todo="{{ $item->kind }}">
                    <x-action-card :title="$item->title" :hint="$item->hint" :tone="$item->tone" :status="$item->status" :heading-level="3" class="h-full">
                        @if ($item->meta)
                            <x-slot:meta>{{ $item->meta }}</x-slot:meta>
                        @endif
                        <x-slot:action>
                            @if ($item->actionMethod === 'post')
                                <form method="POST" action="{{ $item->actionUrl }}" data-submit-guard>
                                    @csrf
                                    <x-primary-button class="w-full justify-center sm:w-auto" aria-label="{{ $item->actionLabel }}: {{ $item->title }}">{{ $item->actionLabel }}</x-primary-button>
                                </form>
                            @else
                                <x-site.button :href="$item->actionUrl" aria-label="{{ $item->actionLabel }}: {{ $item->title }}">{{ $item->actionLabel }}</x-site.button>
                            @endif
                        </x-slot:action>
                        @if ($item->secondaryLabel && $item->secondaryUrl)
                            <x-slot:secondary><a href="{{ $item->secondaryUrl }}">{{ $item->secondaryLabel }}</a></x-slot:secondary>
                        @endif
                    </x-action-card>
                </li>
            @endforeach
        </ul>
    @endif
</section>
