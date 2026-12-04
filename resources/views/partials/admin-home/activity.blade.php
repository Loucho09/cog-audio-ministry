{{-- Recent activity, newest first (design lock): text + mono time, time on the right on PC ("10 MIN"), under the text on tablet and phone ("10 MIN AGO").
     3 items (AdminHome asks for 3); the phone shows the first 2. $activity = Collection<ActivityItem> (AdminOverview). --}}
<section aria-labelledby="activity-heading" data-activity class="flex min-w-0 flex-col gap-2.5 rounded-console border border-border bg-surface p-3.5 md:p-4 xl:px-[1.125rem] dark:border-control">
    <h2 id="activity-heading" class="text-[1.0625rem] font-bold text-text md:text-base xl:text-[1.0625rem]">{{ __('terms.admin_home.activity') }}</h2>
    @forelse ($activity as $entry)
        <div class="{{ $loop->index >= 2 ? 'hidden md:flex' : 'flex' }} flex-col gap-0.5 text-sm xl:flex-row xl:items-start xl:justify-between xl:gap-2.5">
            @if ($entry->url)
                <a href="{{ $entry->url }}" class="flex min-h-11 min-w-0 items-center break-words text-text hover:underline xl:min-h-0 xl:items-start focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ $entry->text }}</a>
            @else
                <span class="min-w-0 break-words text-text">{{ $entry->text }}</span>
            @endif
            <time datetime="{{ $entry->at->toIso8601String() }}" class="shrink-0 font-mono text-[0.6875rem] tracking-[0.06em] text-body">
                <span class="xl:hidden">{{ \App\Support\AgoLabel::activity($entry->at, true) }}</span><span class="hidden xl:inline">{{ \App\Support\AgoLabel::activity($entry->at) }}</span>
            </time>
        </div>
    @empty
        <p data-activity-empty class="text-sm text-body">{{ __('terms.admin_home.activity_none') }}</p>
    @endforelse
</section>
