{{-- "This week": the member's duties in the next 7 days with a plain status word. --}}
<section aria-labelledby="week-heading" class="flex flex-col gap-3 rounded-card border border-border bg-surface p-5 shadow-card sm:p-6">
    <div class="flex items-center justify-between gap-3">
        <h2 id="week-heading" class="text-lg font-bold text-text">{{ __('terms.home.this_week') }}</h2>
        <a href="#duties-heading" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">{{ __('terms.home.see_all') }}</a>
    </div>

    @if ($home->week->isEmpty())
        <p class="text-sm text-body">{{ __('terms.home.nothing_week') }}</p>
    @else
        <ul class="divide-y divide-border">
            @foreach ($home->week as $row)
                @php
                    $pillClass = match ($row['tone']) {
                        'cover' => 'bg-accent/10 text-accent-text',
                        'confirmed' => 'bg-primary/10 text-primary-dark dark:text-primary',
                        'covered' => 'bg-text/5 text-body',
                        default => 'bg-text/10 text-text',
                    };
                @endphp
                <li data-week-row class="flex items-center gap-3 py-3.5 first:pt-1 last:pb-0">
                    <div class="flex w-12 shrink-0 flex-col items-center leading-none">
                        <span class="font-mono text-[0.6875rem] uppercase text-body">{{ $row['day'] }}</span>
                        <span class="mt-1 font-mono text-[1.375rem] font-semibold tabular-nums text-text">{{ $row['number'] }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="break-words text-[0.9375rem] font-semibold text-text">{{ $row['title'] }}</p>
                        <p class="break-words text-[0.8125rem] text-body">{{ $row['when'] }} · {{ $row['role'] }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $pillClass }}">{{ $row['pill'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
