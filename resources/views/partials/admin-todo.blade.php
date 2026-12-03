{{-- "What needs you today?": one card per kind of work, one main button each. $inbox = Collection<TodoItem> from App\Services\AdminTodo. --}}
<section aria-labelledby="inbox-heading">
    <p class="t-label">{{ __('terms.inbox.label') }}</p>
    <h2 id="inbox-heading" class="mt-1 text-2xl font-bold tracking-tight text-text">{{ __('terms.inbox.heading') }}</h2>

    @if ($inbox->isEmpty())
        <div class="mt-4 flex items-start gap-3 rounded-console border border-border bg-surface p-4 sm:p-5">
            <x-tabler-icon name="circle-check" class="mt-0.5 h-6 w-6 shrink-0 text-primary-dark dark:text-primary" />
            <div class="min-w-0">
                <p class="text-lg font-semibold text-text">{{ __('terms.inbox.all_clear') }}</p>
                <p class="mt-1 text-sm text-text">{{ __('terms.inbox.all_clear_hint') }}</p>
            </div>
        </div>
    @else
        <ul class="mt-4 grid gap-4 lg:grid-cols-2">
            @foreach ($inbox as $item)
                <li class="min-w-0" data-inbox="{{ $item->kind }}">
                    <x-action-card :title="$item->title" :hint="$item->hint" :tone="$item->tone" :status="$item->status" :heading-level="3" class="h-full">
                        @if ($item->meta)
                            <x-slot:meta>{{ $item->meta }}</x-slot:meta>
                        @endif
                        <x-slot:action>
                            @if ($item->actionMethod === 'post')
                                <form method="POST" action="{{ $item->actionUrl }}" data-submit-guard>
                                    @csrf
                                    <x-site.button type="submit" aria-label="{{ $item->actionLabel }}: {{ $item->title }}">{{ $item->actionLabel }}</x-site.button>
                                </form>
                            @else
                                <x-site.button :href="$item->actionUrl" aria-label="{{ $item->actionLabel }}: {{ $item->title }}">{{ $item->actionLabel }}</x-site.button>
                            @endif
                            @if ($item->secondaryUrl)
                                <a href="{{ $item->secondaryUrl }}" class="text-sm font-semibold text-primary-dark underline dark:text-primary">{{ $item->secondaryLabel }}</a>
                            @endif
                        </x-slot:action>
                    </x-action-card>
                </li>
            @endforeach
        </ul>
    @endif
</section>
