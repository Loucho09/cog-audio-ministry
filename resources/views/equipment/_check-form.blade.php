{{--
    Weekly check card (admins of the item's branch and the super-admin only; App\Services\EquipmentChecks).
    Same shape as the return form: an optional note, then one tap: OK (main) or Needs repair. Each button has its own icon and word.
    Uses from the parent view: $item, $nextCheckAt.
--}}
@php
    use App\Enums\EquipmentCheckResult;

    $tz = config('app.timezone');
    $looks = ['ok' => 'ov-btn-main', 'needs_repair' => 'ac-btn-danger'];
    $icons = ['ok' => 'heroicon-o-check', 'needs_repair' => 'heroicon-o-wrench-screwdriver'];
@endphp

<section data-enter data-check-card aria-labelledby="check-heading" class="ov-card">
    <div class="ov-card-head">
        <h2 id="check-heading" class="ov-title">{{ __('gear_checks.card_title') }}</h2>
    </div>

    <dl class="ac-facts">
        <div>
            <dt>{{ __('gear_checks.last_checked') }}</dt>
            <dd>{{ $item->last_checked_at?->timezone($tz)->format('D, M j · g:i A') ?? __('gear_checks.never') }}</dd>
        </div>
        <div>
            <dt>{{ __('gear_checks.next') }}</dt>
            <dd>
                @if ($nextCheckAt === null)
                    {{ $item->status === App\Enums\EquipmentStatus::Borrowed ? __('gear_checks.after_return') : __('gear_checks.not_needed') }}
                @elseif ($nextCheckAt->lte(now()))
                    {{ __('gear_checks.due_now') }}
                @else
                    {{ $nextCheckAt->timezone($tz)->format('D, M j') }}
                @endif
            </dd>
        </div>
    </dl>

    <form method="POST" action="{{ route('equipment.check', $item) }}" x-data="{ busy: false, result: '' }" @submit="setTimeout(() => busy = true, 0)" @pageshow.window="busy = false" class="ac-form">
        @csrf
        {{-- Disabled buttons are not sent, so the chosen result travels in a hidden input set on click. --}}
        <input type="hidden" name="result" x-bind:value="result">
        <p class="ov-note ac-hint">{{ __('gear_checks.card_hint') }} {{ __('gear_checks.repair_hint') }}</p>

        <div>
            <label for="check-note" class="mh-label">{{ __('gear_checks.note') }}</label>
            <textarea id="check-note" name="note" rows="2" maxlength="500" placeholder="{{ __('gear_checks.note_hint') }}" class="mh-field">{{ old('result') ? old('note') : '' }}</textarea>
        </div>

        <div class="ac-conditions">
            @foreach (EquipmentCheckResult::cases() as $result)
                <button type="submit" name="result" value="{{ $result->value }}" @click="result = '{{ $result->value }}'" x-bind:disabled="busy" class="ov-btn {{ $looks[$result->value] }}">{{ svg($icons[$result->value], '', ['aria-hidden' => 'true']) }}{{ $result->label() }}</button>
            @endforeach
        </div>
        <p x-show="busy" x-cloak role="status" class="ov-note">{{ __('terms.gear.saving') }}</p>
    </form>
</section>
