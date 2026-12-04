{{-- "Gear with you": open loans. Return opens the scan page for that item (it asks how the gear is). Hidden when nothing is borrowed. --}}
@if ($home->borrowed->isNotEmpty())
    <section aria-labelledby="gear-heading" data-gear class="flex flex-col gap-2.5">
        <h2 id="gear-heading" class="text-lg font-bold text-text">{{ __('terms.home.gear_title') }}</h2>
        <p class="text-sm text-body">{{ trans_choice('terms.home.gear_count', $home->borrowed->count(), ['count' => $home->borrowed->count()]) }}</p>
        <ul class="divide-y divide-border rounded-console border border-border bg-surface">
            @foreach ($home->borrowed as $loan)
                <li class="flex items-center gap-3 p-4">
                    <div aria-hidden="true" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-console bg-text/5 text-text">
                        <x-tabler-icon name="microphone" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="break-words text-[0.9375rem] font-semibold text-text">{{ $loan->item->name }}</p>
                        <p class="text-[0.8125rem] text-body">{{ __('terms.home.gear_since', ['when' => $loan->borrowed_at->timezone(config('app.timezone'))->format('D')]) }}</p>
                    </div>
                    <a href="{{ route('equipment.scan', $loan->item) }}" aria-label="{{ __('Bring back :name', ['name' => $loan->item->name]) }}" class="inline-flex min-h-11 shrink-0 items-center rounded-console border border-control px-3.5 text-sm font-semibold text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('terms.things.bring_back') }}</a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
