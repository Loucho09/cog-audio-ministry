{{-- "Other announcements": live, not pinned. "Got it" shows only when the member has the unread notification for the post. $width, $motion. --}}
<section {{ $motion }} aria-labelledby="announcements-heading" class="ov-card {{ $width }}">
    <div class="ov-card-head">
        <h2 id="announcements-heading" class="ov-title">{{ __('terms.home.other_announcements') }}</h2>
    </div>

    @if ($home->announcements->isEmpty())
        <p class="ov-empty">{{ __('terms.home.no_announcements') }}</p>
    @else
        <ul class="ov-rows ov-rows-lined ov-rows-plain mh-rows">
            @foreach ($home->announcements as $post)
                <li x-data="{ open: false }" data-announcement="{{ $post['id'] }}" class="mh-post">
                    <p class="mh-mono mh-caps">{{ $post['date'] }}</p>
                    <h3 class="ov-pin-title">{{ $post['title'] }}</h3>
                    <p x-show="!open" class="ov-pin-text">{{ $post['excerpt'] }}</p>
                    @if ($post['truncated'])
                        <p x-show="open" x-cloak class="ov-pin-text">{!! nl2br(e($post['body'])) !!}</p>
                    @endif
                    @include('partials.member-b.post-actions', ['gotIt' => $post['readUrl']])
                </li>
            @endforeach
        </ul>
    @endif
</section>
