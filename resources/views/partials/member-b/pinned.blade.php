{{-- "From your admin": the pinned announcements, a private message for this member first. Members cannot close a branch pin; a private
     message has "Got it", which unpins it, and a branch pin has it while its notification is unread. $home->pinned, $width, $motion. --}}
<section {{ $motion }} aria-labelledby="pinned-heading" class="ov-card {{ $width }}">
    <div class="ov-card-head">
        <h2 id="pinned-heading" class="ov-title">{{ __('terms.home.from_admin') }}</h2>
    </div>
    <ul class="ov-rows ov-rows-lined ov-rows-plain mh-rows">
        @foreach ($home->pinned as $pin)
            @php $private = $pin['private'] ?? false; @endphp
            <li data-pinned="{{ $pin['id'] }}" x-data="{ open: false }" class="mh-post">
                <p class="mh-mono">{{ $private ? __('terms.home.private_label') : __('terms.home.pinned_short') }} · <span class="mh-caps">{{ $pin['date'] }}</span></p>
                <h3 class="ov-pin-title">{{ $pin['title'] }}</h3>
                <p x-show="!open" class="ov-pin-text">{{ $pin['excerpt'] }}</p>
                @if ($pin['truncated'])
                    <p x-show="open" x-cloak class="ov-pin-text">{!! nl2br(e($pin['body'])) !!}</p>
                @endif
                @include('partials.member-b.post-actions', ['post' => $pin, 'gotIt' => $pin['dismissUrl'] ?? $pin['readUrl']])
            </li>
        @endforeach
    </ul>
</section>
