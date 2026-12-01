{{--
    "Your cover request": three steps (Asked, <name> said yes, Admin OK) and the plain promise that the member
    is still on duty until the admin approves. Step is read from the swap status: open = waiting for a yes,
    claimed = waiting for the admin. The member can cancel while it is open or claimed.
    Props: swap (DutySwap with claimedBy and requestedUser loaded).
--}}
@props(['swap'])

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

<div {{ $attributes->merge(['class' => 'rounded-console border border-border bg-surface p-4']) }} data-cover-tracker="{{ $swap->id }}">
    <h4 class="text-base font-semibold text-text">{{ __('terms.duty_card.your_cover') }}</h4>
    <x-step-tracker class="mt-4" :steps="$steps" :current="$current" :label="__('terms.duty_card.your_cover')" />
    <p class="mt-4 text-sm text-text">{{ __('terms.duty_card.still_on_duty') }}</p>

    @if ((int) $swap->offered_by === (int) auth()->id())
        <div class="mt-3 flex flex-col gap-3 sm:flex-row">
            @if ($swap->requested_user_id !== null && $swap->status === \App\Enums\SwapStatus::Open)
                <form method="POST" action="{{ route('swaps.ask-everyone', $swap) }}" data-submit-guard>
                    @csrf
                    <x-ux-button type="submit" class="w-full sm:w-auto">{{ __('terms.duty_card.ask_everyone_instead') }}</x-ux-button>
                </form>
            @endif
            <form method="POST" action="{{ route('swaps.cancel', $swap) }}" data-submit-guard>
                @csrf
                <x-ux-button type="submit" class="w-full sm:w-auto">{{ __('terms.duty_card.cancel_cover') }}</x-ux-button>
            </form>
        </div>
    @endif
</div>
