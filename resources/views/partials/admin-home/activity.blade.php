{{-- Recent activity, newest first. $activity = Collection<ActivityItem> (AdminOverview). --}}
<section aria-labelledby="activity-heading" data-activity class="flex flex-col gap-2.5 rounded-console border border-border bg-surface dark:border-control px-[1.125rem] py-4">
    <h2 id="activity-heading" class="text-[1.0625rem] font-bold text-text">{{ __('terms.admin_home.activity') }}</h2>
    @forelse ($activity as $entry)
        <div class="flex items-start justify-between gap-3 text-sm">
            @if ($entry->url)
                <a href="{{ $entry->url }}" class="min-w-0 break-words text-text hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ $entry->text }}</a>
            @else
                <span class="min-w-0 break-words text-text">{{ $entry->text }}</span>
            @endif
            <time datetime="{{ $entry->at->toIso8601String() }}" class="shrink-0 pt-0.5 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-body">{{ $entry->at->diffForHumans(['short' => true, 'parts' => 1]) }}</time>
        </div>
    @empty
        <p data-activity-empty class="text-sm text-body">{{ __('terms.admin_home.activity_none') }}</p>
    @endforelse
</section>
