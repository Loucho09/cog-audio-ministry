{{-- Security section (brain/Features/recovery-email.md): recovery email status + change form. Its own form (the settings form above has one
     Save button for language, theme and emails). Members and admins. --}}
@php
    $hasVerified = $user->hasVerifiedRecoveryEmail();
    $pending = $user->pending_recovery_email;
    $securityStatus = session('status') !== 'settings-saved' ? session('status') : null;
@endphp

<section id="security" data-security-section aria-labelledby="security-heading" class="ov-card ov-half">
    <h2 id="security-heading" class="ov-title">{{ __('security.settings.heading') }}</h2>
    <p class="ov-note ac-hint">{{ __('security.settings.intro') }}</p>

    @if ($securityStatus)
        <x-account-flash class="ac-flash-in">{{ $securityStatus }}</x-account-flash>
    @endif
    @if ($errors->has('resend'))
        <x-account-flash error class="ac-flash-in">{{ $errors->first('resend') }}</x-account-flash>
    @endif

    <dl class="ac-facts">
        <div>
            <dt>{{ __('security.settings.recovery_label') }}</dt>
            <dd>
                <span data-recovery-masked>{{ $hasVerified ? \App\Support\MaskedEmail::mask($user->recovery_email) : __('security.settings.none') }}</span>
                <span @class(['ov-status', 'ov-status-yes' => $hasVerified, 'ov-status-need' => ! $hasVerified])>{{ svg($hasVerified ? 'heroicon-o-check' : 'heroicon-o-exclamation-circle', '', ['aria-hidden' => 'true']) }}{{ $hasVerified ? __('security.settings.verified') : __('security.settings.not_verified') }}</span>
            </dd>
        </div>
    </dl>

    @if (filled($pending))
        <div data-recovery-pending class="ac-pending">
            <p>{{ __('security.settings.pending', ['email' => \App\Support\MaskedEmail::mask($pending)]) }}</p>
            <form method="POST" action="{{ route('security.setup.resend') }}" class="mh-actions" data-submit-guard>
                @csrf
                <x-account-save :main="false" :saving="__('security.setup.sending')">{{ __('security.recovery.resend') }}</x-account-save>
            </form>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.recovery-email.update') }}" class="ac-form" data-submit-guard>
        @csrf
        <h3 class="ov-row-title">{{ $hasVerified ? __('security.settings.change') : __('security.settings.add') }}</h3>
        {{-- Hidden username so password managers match the password field to this account. --}}
        <input type="text" autocomplete="username" value="{{ $user->email }}" hidden readonly>

        <x-account-field id="recovery_email" name="recovery_email" type="email" :label="__('security.settings.new_label')" :value="old('recovery_email')"
            :hint="__('security.recovery.hint').($hasVerified ? ' '.__('security.settings.old_stays') : '')"
            :messages="$errors->get('recovery_email')" required inputmode="email" autocomplete="email" maxlength="255" />
        <x-account-field id="security_current_password" name="current_password" type="password" :label="__('security.settings.current_password')"
            :hint="__('security.settings.current_password_hint')" :messages="$errors->get('current_password')" required autocomplete="current-password" />

        <div class="mh-actions"><x-account-save :saving="__('security.setup.sending')">{{ __('security.settings.send') }}</x-account-save></div>
    </form>
</section>
