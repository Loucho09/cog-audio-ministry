{{--
    "Your cover request": three steps (Asked, <name> said yes, Admin OK) and the plain promise that the member
    is still on duty until the admin approves. Step is read from the swap status: open = waiting for a yes,
    claimed = waiting for the admin. The member can cancel while it is open or claimed.
    Props: swap (DutySwap with claimedBy and requestedUser loaded), compact (steps and promise only, for the next duty panel).
--}}
@props(['swap', 'compact' => false])

@php
    $claimed = $swap->status === \App\Enums\SwapStatus::Claimed;
    $yesName = $swap->claimedBy?->name ?? $swap->requestedUser?->name;
    $steps = [
        __('terms.duty_card.step_asked'),
        $yesName ? __('terms.duty_card.step_said_yes', ['name' => $yesName]) : __('terms.duty_card.step_someone'),
        __('terms.duty_card.step_admin'),
    ];
    $current = $claimed ? 3 : 2;
@endphp

<div {{ $attributes->merge(['class' => 'mh-tracker']) }} data-cover-tracker="{{ $swap->id }}">
    @unless ($compact)
        <h3 class="mh-panel-title">{{ __('terms.duty_card.your_cover') }}</h3>
        {{ $slot }}
    @endunless
    <x-step-tracker class="mt-4" :steps="$steps" :current="$current" :label="__('terms.duty_card.your_cover')" />
    <p class="ov-note mt-4">{{ __('terms.duty_card.still_on_duty') }}</p>

    @if (! $compact && (int) $swap->offered_by === (int) auth()->id())
        <div class="mh-actions">
            @if ($swap->requested_user_id !== null && $swap->status === \App\Enums\SwapStatus::Open)
                <form method="POST" action="{{ route('swaps.ask-everyone', $swap) }}" data-submit-guard>
                    @csrf
                    <button type="submit" class="group ov-btn"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.duty_card.ask_everyone_instead') }}</x-loading-label></button>
                </form>
            @endif
            <form method="POST" action="{{ route('swaps.cancel', $swap) }}" data-submit-guard>
                @csrf
                <button type="submit" class="group ov-btn"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.duty_card.cancel_cover') }}</x-loading-label></button>
            </form>
        </div>
    @endif
</div>
