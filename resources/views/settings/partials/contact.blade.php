{{-- Contact number (brain/Features/member-phone.md): optional Philippine mobile, contact only (no texts, no sign-in).
     Its own form, like the Security card. Empty + Save removes the number. Errors use their own "phone" bag. --}}
@php
    $phoneStatus = session('phone_status');
    $hasPhone = filled($user->phone);
@endphp

<div id="contact" data-contact-section>
    @if (in_array($phoneStatus, ['saved', 'cleared'], true))
        <x-account-flash class="ac-flash-in">{{ __('settings.contact.'.$phoneStatus) }}</x-account-flash>
    @endif
    <x-edit-row :label="__('settings.contact.heading')" :open="$errors->getBag('phone')->any()" hash="contact" :saved="filled($phoneStatus)">
        <x-slot:value><span data-phone-current>{{ $hasPhone ? \App\Support\PhilippinePhone::format($user->phone) : __('settings.contact.none') }}</span></x-slot:value>
        <p class="ov-note">{{ __('settings.contact.intro') }}</p>
        <form method="POST" action="{{ route('settings.phone.update') }}" class="ac-form" data-submit-guard>
            @csrf
            @method('PATCH')
            <x-account-field id="phone" name="phone" type="tel" :label="__('settings.contact.field')"
                :value="old('phone', \App\Support\PhilippinePhone::format($user->phone))"
                :hint="__('settings.contact.hint').($hasPhone ? ' '.__('settings.contact.clear_hint') : '')"
                :messages="$errors->getBag('phone')->get('phone')" inputmode="tel" autocomplete="tel" maxlength="25" />

            <div class="mh-actions"><x-account-save :saving="__('settings.contact.saving')">{{ __('settings.contact.save') }}</x-account-save></div>
        </form>
    </x-edit-row>
</div>
