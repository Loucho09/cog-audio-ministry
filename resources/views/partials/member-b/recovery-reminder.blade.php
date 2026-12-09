{{-- Recovery email reminder (brain/Features/recovery-email.md): shown under the pinned card until a recovery email is verified.
     One action: "Add now" opens the Security section in /settings. Phone: stacked; md+: text left, button right. --}}
@if (auth()->user() && ! auth()->user()->hasVerifiedRecoveryEmail())
    <x-card look="app" data-recovery-reminder data-enter class="!h-auto gap-3 md:flex-row md:items-center md:justify-between md:gap-6">
        <div class="min-w-0">
            <p class="t-label text-muted">{{ __('security.dashboard.reminder_label') }}</p>
            <p class="mt-1.5 text-[0.9375rem] font-semibold text-text">{{ __('security.dashboard.reminder') }}</p>
        </div>
        <x-button look="app" :href="route('settings.edit').'#security'" class="w-full shrink-0 md:w-auto">{{ __('security.dashboard.add_now') }}</x-button>
    </x-card>
@endif
