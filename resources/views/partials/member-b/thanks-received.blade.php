{{-- "Thanks you got" on the member home: the newest notes to the member (App\Services\ThankYouNotes::received). Left out when there are none. --}}
@if (($thanksReceived ?? collect())->isNotEmpty())
    <section data-reveal aria-labelledby="thanks-received-heading" class="ov-card">
        <div class="ov-card-head">
            <h2 id="thanks-received-heading" class="ov-title">{{ __('thanks.received_title') }}</h2>
            <a href="{{ route('member.page', 'branch') }}#thanks-heading" class="ov-link">{{ __('thanks.see_wall') }}</a>
        </div>
        <ul class="ov-rows ov-rows-lined mh-rows">
            @foreach ($thanksReceived as $note)
                <li class="ov-row">
                    @include('partials.admin-home.ring', ['name' => 'heroicon-o-heart'])
                    <div class="ov-row-text">
                        <p class="ov-row-title">{{ __('thanks.received_from', ['name' => $note->sender->name]) }}</p>
                        <p class="ov-row-hint">{{ $note->body }}</p>
                    </div>
                    <form method="POST" action="{{ route('thanks.hide', $note) }}" data-submit-guard onsubmit="return confirm(@js(__('thanks.hide_confirm')))">
                        @csrf
                        <button type="submit" aria-label="{{ __('thanks.hide_label', ['name' => $note->sender->name]) }}" class="ov-btn ov-row-btn">{{ __('thanks.hide') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@endif
