{{-- Facebook profile link (brain/Features/facebook-profile-link.md): copied from the join application, editable here.
     Its own form, like the contact card. Empty + Save removes the link. Errors use their own "facebook" bag. --}}
@php
    $facebookStatus = session('facebook_status');
    $hasFacebook = filled($user->facebook_url);
@endphp

<div id="facebook" data-facebook-section>
    @if (in_array($facebookStatus, ['saved', 'cleared'], true))
        <x-account-flash class="ac-flash-in">{{ __('settings.facebook.'.$facebookStatus) }}</x-account-flash>
    @endif
    <x-edit-row :label="__('settings.facebook.heading')" :open="$errors->getBag('facebook')->any()" hash="facebook" :saved="filled($facebookStatus)">
        <x-slot:value><span data-facebook-current>{{ $hasFacebook ? preg_replace('~^https://(www\.)?~', '', $user->facebook_url) : __('settings.facebook.none') }}</span></x-slot:value>
        <p class="ov-note">{{ __('settings.facebook.intro') }}</p>
        @if ($hasFacebook && str_starts_with($user->facebook_url, 'https://'))
            <p><a href="{{ $user->facebook_url }}" target="_blank" rel="noopener noreferrer nofollow" class="ov-link">{{ __('settings.facebook.open') }}</a></p>
        @endif
        <form method="POST" action="{{ route('settings.facebook.update') }}" class="ac-form" data-submit-guard>
            @csrf
            @method('PATCH')
            <x-account-field id="facebook_url" name="facebook_url" type="url" :label="__('settings.facebook.field')"
                :value="old('facebook_url', $user->facebook_url)"
                :hint="__('settings.facebook.hint').($hasFacebook ? ' '.__('settings.facebook.clear_hint') : '')"
                :messages="$errors->getBag('facebook')->get('facebook_url')" inputmode="url" autocomplete="url" maxlength="255" />

            <div class="mh-actions"><x-account-save :saving="__('settings.facebook.saving')">{{ __('settings.facebook.save') }}</x-account-save></div>
        </form>
    </x-edit-row>
</div>
