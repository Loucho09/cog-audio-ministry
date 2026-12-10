<div class="ov-card-head">
    <h2 id="details-heading" class="ov-title">{{ __('Your details') }}</h2>
</div>
<p class="ov-note ov-card-sub">{{ __('Your name and email.') }}</p>

<form id="send-verification" method="post" action="{{ route('verification.send') }}" data-submit-guard>
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}" class="ac-form" data-submit-guard>
    @csrf
    @method('patch')

    <x-account-field id="name" name="name" :label="__('Name')" :value="old('name', $user->name)" :messages="$errors->get('name')" required autocomplete="name" />
    <x-account-field id="email" name="email" type="email" :label="__('Email')" :value="old('email', $user->email)" :messages="$errors->get('email')" required autocomplete="username" />

    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
        <div class="ac-unverified">
            <p>{{ __('Your email address is unverified.') }}</p>
            <button form="send-verification" class="group ov-link"><x-loading-label :loading-text="__('Sending…')">{{ __('Click here to re-send the verification email.') }}</x-loading-label></button>
        </div>
    @endif

    <x-account-field id="current_password" name="current_password" type="password" :label="__('Current password (only needed to change your email)')" :messages="$errors->get('current_password')" autocomplete="current-password" />

    <div class="mh-actions"><x-account-save :saving="__('Saving…')">{{ __('Save') }}</x-account-save></div>
</form>
