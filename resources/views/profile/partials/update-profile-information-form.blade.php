{{-- "Your details": one line each for name and email. Both post to profile.update, so each form sends the other value along unchanged. --}}
<div class="ov-card-head">
    <h2 id="details-heading" class="ov-title">{{ __('Your details') }}</h2>
</div>
<form id="send-verification" method="post" action="{{ route('verification.send') }}" data-submit-guard>
    @csrf
</form>

@if (filled($user->pending_email))
    <form id="cancel-email-change" method="post" action="{{ route('profile.email.cancel') }}" data-submit-guard>
        @csrf
        @method('delete')
    </form>
@endif

<x-edit-row :label="__('Name')" :open="$errors->has('name')">
    <x-slot:value>{{ $user->name }}</x-slot:value>
    <form method="post" action="{{ route('profile.update') }}" class="ac-form" data-submit-guard>
        @csrf
        @method('patch')
        <input type="hidden" name="email" value="{{ $user->email }}">
        <x-account-field id="name" name="name" :label="__('Name')" :value="old('name', $user->name)" :messages="$errors->get('name')" required autocomplete="name" />
        <div class="mh-actions"><x-account-save :saving="__('Saving…')">{{ __('Save') }}</x-account-save></div>
    </form>
</x-edit-row>

<x-edit-row :label="__('Email')" :open="$errors->hasAny(['email', 'current_password'])">
    <x-slot:value>{{ $user->email }}</x-slot:value>
    <form method="post" action="{{ route('profile.update') }}" class="ac-form" data-submit-guard>
        @csrf
        @method('patch')
        <input type="hidden" name="name" value="{{ $user->name }}">
        <x-account-field id="email" name="email" type="email" :label="__('Email')" :value="old('email', $user->email)" :messages="$errors->get('email')" required autocomplete="username" />
        <x-account-field id="current_password" name="current_password" type="password" :label="__('Current password (only needed to change your email)')" :messages="$errors->get('current_password')" autocomplete="current-password" />
        <div class="mh-actions"><x-account-save :saving="__('Saving…')">{{ __('Save') }}</x-account-save></div>
    </form>
</x-edit-row>

@if (filled($user->pending_email))
    <div class="ac-unverified" data-email-pending>
        <p>{{ __('security.email_change.pending', ['email' => \App\Support\MaskedEmail::mask($user->pending_email)]) }}</p>
        <button form="cancel-email-change" class="group ov-link"><x-loading-label :loading-text="__('Cancelling…')">{{ __('security.email_change.cancel') }}</x-loading-label></button>
    </div>
@endif

@if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
    <div class="ac-unverified">
        <p>{{ __('Your email address is unverified.') }}</p>
        <button form="send-verification" class="group ov-link"><x-loading-label :loading-text="__('Sending…')">{{ __('Click here to re-send the verification email.') }}</x-loading-label></button>
    </div>
@endif
