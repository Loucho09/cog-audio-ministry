{{-- Recent activity, newest first: text left, time right. 3 items (AdminHome asks for 3). $activity = Collection<ActivityItem> (AdminOverview). --}}
<section aria-labelledby="activity-heading" data-activity data-enter class="ov-card ov-third">
    <div class="ov-card-head">
        <h2 id="activity-heading" class="ov-title">{{ __('terms.admin_home.activity') }}</h2>
    </div>
    @if ($activity->isEmpty())
        <p data-activity-empty class="ov-empty">{{ __('terms.admin_home.activity_none') }}</p>
    @else
        <ul class="ov-rows ov-rows-lined ov-rows-plain">
            @foreach ($activity as $entry)
                <li class="ov-log">
                    @if ($entry->url)
                        <a href="{{ $entry->url }}" class="ov-log-text ov-log-link">{{ $entry->text }}</a>
                    @else
                        <span class="ov-log-text">{{ $entry->text }}</span>
                    @endif
                    <time datetime="{{ $entry->at->toIso8601String() }}" class="ov-note">{{ \App\Support\AgoLabel::activity($entry->at) }}</time>
                </li>
            @endforeach
        </ul>
    @endif
</section>
