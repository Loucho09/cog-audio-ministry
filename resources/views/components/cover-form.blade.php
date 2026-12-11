{{--
    "Who can cover?" form: ask everyone in the branch, or one teammate, then Send request.
    Needs an Alpine parent with `who` ('everyone' | 'one') and `reason` ('' or a reason key). Only UI state lives there;
    the rules (free teammates, started events, one request per duty) are DutySwapService::askForCover / coverCandidates.
    Look: resources/css/member-home.css. Props: duty (DutyAssignment, event and dutyRole loaded), people (Collection<User> from coverCandidates),
    idPrefix (another one when the same duty has two forms on the page).
--}}
@props(['duty', 'people', 'idPrefix' => 'cover-person'])

<form method="POST" action="{{ route('swaps.ask', $duty) }}" data-submit-guard {{ $attributes->class(['mh-cover-form']) }}>
    @csrf
    <input type="hidden" name="reason" x-bind:value="reason">

    <label class="mh-choice">
        <input type="radio" name="who" value="everyone" x-model="who" checked>
        <span>{{ __('terms.duty_card.cover_everyone') }}</span>
    </label>

    <label class="mh-choice">
        <input type="radio" name="who" value="one" x-model="who" @disabled($people->isEmpty())>
        <span>{{ __('terms.duty_card.cover_one') }}</span>
    </label>
    @if ($people->isNotEmpty())
        <div x-show="who === 'one'" x-cloak>
            <label for="{{ $idPrefix }}-{{ $duty->id }}" class="mh-label">{{ __('terms.duty_card.cover_pick') }}</label>
            <select id="{{ $idPrefix }}-{{ $duty->id }}" name="person" x-bind:disabled="who !== 'one'" class="mh-field">
                @foreach ($people as $person)
                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="mh-actions">
        <button type="submit" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.duty_card.cover_send') }}</x-loading-label></button>
    </div>
</form>
