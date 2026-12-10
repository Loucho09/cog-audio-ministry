{{-- Recovery email reminder (brain/Features/recovery-email.md): shown until a recovery email is verified.
     One action: "Add now" opens the Security section in /settings. --}}
@if (! auth()->user()->hasVerifiedRecoveryEmail())
    <section aria-label="{{ __('security.dashboard.reminder_label') }}" data-recovery-reminder data-enter class="ov-card">
        <div class="ov-row">
            @include('partials.admin-home.ring', ['name' => 'heroicon-o-lock-closed'])
            <div class="ov-row-text">
                <p class="mh-mono mh-caps">{{ __('security.dashboard.reminder_label') }}</p>
                <p class="ov-row-title">{{ __('security.dashboard.reminder') }}</p>
            </div>
            <a href="{{ route('settings.edit') }}#security" class="ov-btn ov-row-btn">{{ __('security.dashboard.add_now') }}</a>
        </div>
    </section>
@endif
