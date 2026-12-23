{{-- "Gear with you": open loans. The button opens the scan page for that item (it asks how the gear is). $home->borrowed, $width, $motion. --}}
<section {{ $motion }} aria-labelledby="gear-heading" data-gear class="ov-card {{ $width }}">
    <div class="ov-card-head">
        <h2 id="gear-heading" class="ov-title">{{ __('terms.home.gear_title') }}</h2>
    </div>
    <p class="ov-note ov-card-sub">{{ trans_choice('terms.home.gear_count', $home->borrowed->count(), ['count' => $home->borrowed->count()]) }}</p>
    <ul class="ov-rows ov-rows-lined ov-rows-plain mh-rows">
        @foreach ($home->borrowed as $loan)
            <li class="ov-row mh-beside">
                @include('partials.admin-home.ring', ['name' => 'heroicon-o-microphone'])
                <div class="ov-row-text">
                    <p class="ov-row-title">{{ $loan->item->name }}</p>
                    <p class="ov-row-hint">{{ __('terms.home.gear_since', ['when' => $loan->borrowed_at->timezone(config('app.timezone'))->format('D, M j')]) }}</p>
                </div>
                <a href="{{ route('equipment.scan', $loan->item) }}" aria-label="{{ __('Bring back :name', ['name' => $loan->item->name]) }}" class="ov-btn ov-row-btn">{{ __('terms.things.bring_back') }}</a>
            </li>
        @endforeach
    </ul>
</section>
