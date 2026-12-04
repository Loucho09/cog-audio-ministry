<section @if ($borrowed->isNotEmpty()) data-reveal @endif aria-labelledby="borrowed-heading" class="{{ $card }}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="borrowed-heading" class="text-lg font-semibold text-text">{{ $borrowed->isNotEmpty() ? __('Borrowed by you') : __('Equipment') }}</h2>
        <x-site.button variant="secondary" :href="route('equipment.scanner')">{{ __('Scan gear') }}</x-site.button>
    </div>
    @if ($borrowed->isNotEmpty())
        <ul class="mt-4 divide-y divide-text/10">
            @foreach ($borrowed as $loan)
                @php $overdue = $loan->due_at && $loan->due_at->isPast(); @endphp
                <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 py-4 first:pt-0 last:pb-0">
                    <div class="min-w-0">
                        <p class="break-words font-medium text-text">{{ $loan->item->name }}</p>
                        <p class="mt-0.5 font-mono text-xs text-text/70">{{ $loan->item->category }}</p>
                        <p class="mt-1 text-sm text-text/70">
                            {{ __('Since') }} <time datetime="{{ $loan->borrowed_at->toIso8601String() }}">{{ $loan->borrowed_at->timezone(config('app.timezone'))->format('M j, g:i A') }}</time>
                            @if ($loan->due_at)
                                &middot;
                                @if ($overdue)
                                    <span class="font-medium text-accent-text">{{ __('Overdue') }}</span>
                                @endif
                                {{ __('Due') }} <time datetime="{{ $loan->due_at->toIso8601String() }}">{{ $loan->due_at->timezone(config('app.timezone'))->format('M j, g:i A') }}</time>
                            @endif
                        </p>
                    </div>
                    <x-site.button variant="secondary" :href="route('equipment.scan', $loan->item)" aria-label="{{ __('Bring back :name', ['name' => $loan->item->name]) }}">{{ __('terms.things.bring_back') }}</x-site.button>
                </li>
            @endforeach
        </ul>
    @endif
</section>
