<div class="ov-card-head">
    <h2 id="password-heading" class="ov-title">{{ __('Change password') }}</h2>
</div>
<p class="ov-note ov-card-sub">{{ __('Use a long password that only you know.') }}</p>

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

        <div class="mh-actions"><x-account-save :saving="__('Saving…')">{{ __('Save') }}</x-account-save></div>
    </form>
@endif
