{{-- Cover results the member has not read yet (approved / not approved), each with "Got it". $home->updates, $width, $motion. --}}
<section {{ $motion }} aria-labelledby="updates-heading" data-updates class="ov-card {{ $width }}">
    <div class="ov-card-head">
        <h2 id="updates-heading" class="ov-title">{{ __('terms.home.updates') }}</h2>
    </div>
    <ul class="ov-rows ov-rows-lined ov-rows-plain mh-rows">
        @foreach ($home->updates as $item)
            <li class="mh-post">
                <p class="mh-mono mh-caps">{{ $item->status }}</p>
                <h3 class="ov-pin-title">{{ $item->title }}</h3>
                @if ($item->hint)
                    <p class="ov-pin-text">{{ $item->hint }}</p>
                @endif
                <div class="mh-actions mh-actions-small">
                    <form method="POST" action="{{ $item->actionUrl }}" data-submit-guard>
                        @csrf
                        <button type="submit" aria-label="{{ $item->actionLabel }}: {{ $item->title }}" class="group ov-btn"><x-loading-label :loading-text="__('Saving…')">{{ $item->actionLabel }}</x-loading-label></button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
</section>
