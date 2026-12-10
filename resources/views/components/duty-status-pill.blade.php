{{-- Status of a duty: outline pill, icon + word (pick 13.3, look .ov-status in resources/css/admin-overview.css). Only inside .ov.
     needsReply = the duty still waits for the member's answer. --}}
@props(['status', 'needsReply' => false])

@php
    [$look, $icon] = match ($status) {
        \App\Enums\DutyStatus::Assigned => ['ov-status-need', $needsReply ? 'heroicon-o-exclamation-circle' : 'heroicon-o-clock'],
        \App\Enums\DutyStatus::SwapRequested => ['ov-status-need', 'heroicon-o-arrows-right-left'],
        \App\Enums\DutyStatus::Declined => ['ov-status-no', 'heroicon-o-x-mark'],
        default => ['ov-status-yes', 'heroicon-o-check'],
    };
@endphp

<span data-duty-status="{{ $status->value }}" {{ $attributes->class(['ov-status', $look]) }}>{{ svg($icon, '', ['aria-hidden' => 'true']) }}{{ $needsReply ? __('Needs your reply') : __($status->label()) }}</span>
