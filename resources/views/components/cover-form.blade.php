{{--
    "Who can cover?" form: ask everyone in the branch, or one teammate, then Send request.
    Needs an Alpine parent with `who` ('everyone' | 'one') and `reason` ('' or a reason key). Only UI state lives there;
    the rules (free teammates, started events, one request per duty) are DutySwapService::askForCover / coverCandidates.
    Props: duty (DutyAssignment, event and dutyRole loaded), people (Collection<User> from coverCandidates).
--}}
@props(['duty', 'people'])

<form method="POST" action="{{ route('swaps.ask', $duty) }}" data-submit-guard {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @csrf
    <input type="hidden" name="reason" x-bind:value="reason">

    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-console border border-control px-3 py-2 text-sm text-text has-[:checked]:border-primary has-[:checked]:bg-primary/10">
        <input type="radio" name="who" value="everyone" x-model="who" checked class="h-4 w-4 accent-primary">
        {{ __('terms.duty_card.cover_everyone') }}
    </label>

    <div class="rounded-console border border-control px-3 py-2 has-[:checked]:border-primary has-[:checked]:bg-primary/10">
        <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm text-text">
            <input type="radio" name="who" value="one" x-model="who" class="h-4 w-4 accent-primary" @disabled($people->isEmpty())>
            {{ __('terms.duty_card.cover_one') }}
        </label>
        @if ($people->isNotEmpty())
            <label for="cover-person-{{ $duty->id }}" class="sr-only">{{ __('terms.duty_card.cover_pick') }}</label>
            <select id="cover-person-{{ $duty->id }}" name="person" x-bind:disabled="who !== 'one'" class="mt-1 block min-h-11 w-full rounded-console border border-control bg-surface px-3 text-sm text-text focus:border-primary focus:outline-none focus:ring-2 focus:ring-signal">
                @foreach ($people as $person)
                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <x-ux-button type="submit" variant="primary" class="min-h-14 w-full">{{ __('terms.duty_card.cover_send') }}</x-ux-button>
</form>
