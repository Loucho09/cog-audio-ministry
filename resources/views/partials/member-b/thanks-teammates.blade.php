{{-- "Say thanks" on My schedule: services the member served in the last 14 days and who served beside them (App\Services\ThankYouNotes::teammates).
     $thanksTeammates; the card is left out when there is nobody to thank. --}}
@if (($thanksTeammates ?? collect())->isNotEmpty())
    <section data-reveal aria-labelledby="thanks-teammates-heading" class="ov-card">
        <div class="ov-card-head">
            <h2 id="thanks-teammates-heading" class="ov-title">{{ __('thanks.teammates_title') }}</h2>
        </div>
        <p class="ov-note ov-card-sub">{{ __('thanks.teammates_lead', ['days' => \App\Services\ThankYouNotes::WINDOW_DAYS]) }}</p>

        @foreach ($thanksTeammates as $row)
            <h3 class="mh-group-label">{{ $row['event']->name }} · <time datetime="{{ $row['event']->starts_at->toIso8601String() }}">{{ $row['event']->starts_at->timezone(config('app.timezone'))->format('D, M j') }}</time></h3>
            <ul class="ov-rows ov-rows-lined mh-rows">
                @foreach ($row['people'] as $person)
                    <li class="ov-row mh-beside">
                        @include('partials.admin-home.ring', ['name' => 'heroicon-o-heart'])
                        <div class="ov-row-text">
                            <p class="ov-row-title">{{ $person->name }}</p>
                        </div>
                        <a href="{{ route('thanks.create', ['to' => $person->id, 'event' => $row['event']->id]) }}" aria-label="{{ __('thanks.say_thanks_to', ['name' => $person->name]) }}" class="ov-btn ov-row-btn">{{ __('thanks.say_thanks') }}</a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </section>
@endif
