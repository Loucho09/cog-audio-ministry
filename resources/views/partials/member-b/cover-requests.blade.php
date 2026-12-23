{{-- "Your cover request" beside the duties on My schedule: one navy panel per live request, with its steps and Cancel. $duties. --}}
@foreach ($duties->where('status', \App\Enums\DutyStatus::SwapRequested) as $duty)
    @continue(! $swap = $duty->swaps->sortByDesc('id')->first())
    <section data-enter id="cover-request-{{ $swap->id }}" aria-label="{{ __('terms.duty_card.your_cover') }}" class="ov-card mh-navy">
        <x-cover-tracker :swap="$swap">
            <p class="mh-navy-date">{{ $duty->event->starts_at->timezone(config('app.timezone'))->format('D, M j') }}</p>
            <p class="ov-note">{{ $duty->event->name }} · {{ $duty->event->starts_at->timezone(config('app.timezone'))->format('g:i A') }}</p>
        </x-cover-tracker>
    </section>
@endforeach
