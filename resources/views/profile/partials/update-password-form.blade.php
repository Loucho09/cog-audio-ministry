<x-edit-row :label="__('Password')" :action="__('Change password')" :open="$errors->updatePassword->any()">
    <x-slot:value><span aria-hidden="true">••••••••</span></x-slot:value>
    <p class="ov-note">{{ __('Use a long password that only you know.') }}</p>
    @if (auth()->user()->must_change_password)
        <p class="ov-empty">{{ __('You are using a temporary password. Please set your own on the change password page.') }}</p>
        <div class="mh-actions"><a href="{{ route('password.change') }}" class="ov-btn">{{ __('Change password') }}</a></div>
    @else
        <form method="post" action="{{ route('password.update') }}" class="ac-form" data-submit-guard>
            @csrf
            @method('put')
            {{-- Hidden username so password managers know which account this password is for (no name: not submitted). --}}
            <input type="text" autocomplete="username" value="{{ auth()->user()->email }}" hidden readonly>

            <x-account-field id="update_password_current_password" name="current_password" type="password" :label="__('Current password')" :messages="$errors->updatePassword->get('current_password')" autocomplete="current-password" />
            <x-account-field id="update_password_password" name="password" type="password" :label="__('New password')" :messages="$errors->updatePassword->get('password')" />
            <x-account-field id="update_password_password_confirmation" name="password_confirmation" type="password" :label="__('Type the new password again')" :messages="$errors->updatePassword->get('password_confirmation')" />

            {{-- This device stays signed in either way. --}}
            @php($otherDevices = old('other_devices', \App\Http\Controllers\Auth\PasswordController::SIGN_OUT_OTHERS))
            <fieldset data-password-other-devices>
                <legend class="mh-label">{{ __('terms.profile_page.other_devices') }}</legend>
                <div class="ac-choices">
                    <label class="mh-choice ac-choice-tall">
                        <input type="radio" name="other_devices" value="{{ \App\Http\Controllers\Auth\PasswordController::SIGN_OUT_OTHERS }}" @checked($otherDevices !== \App\Http\Controllers\Auth\PasswordController::STAY_SIGNED_IN)>
                        <span>{{ __('terms.profile_page.sign_out_others') }}<small class="ac-choice-hint">{{ __('terms.profile_page.sign_out_others_hint') }}</small></span>
                    </label>
                    <label class="mh-choice ac-choice-tall">
                        <input type="radio" name="other_devices" value="{{ \App\Http\Controllers\Auth\PasswordController::STAY_SIGNED_IN }}" @checked($otherDevices === \App\Http\Controllers\Auth\PasswordController::STAY_SIGNED_IN)>
                        <span>{{ __('terms.profile_page.stay_signed_in') }}<small class="ac-choice-hint">{{ __('terms.profile_page.stay_signed_in_hint') }}</small></span>
                    </label>
                </div>
                <x-input-error :messages="$errors->updatePassword->get('other_devices')" class="mh-error" />
            </fieldset>

            <div class="mh-actions"><x-account-save :saving="__('Saving…')">{{ __('Save') }}</x-account-save></div>
        </form>
    @endif
</x-edit-row>
