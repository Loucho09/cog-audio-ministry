{{-- Contact number (brain/Features/member-phone.md): optional Philippine mobile, contact only (no texts, no sign-in).
     Its own form, like the Security card. Empty + Save removes the number. Errors use their own "phone" bag. --}}
@php
    $phoneStatus = session('phone_status');
    $hasPhone = filled($user->phone);
@endphp

<section id="contact" data-contact-section aria-labelledby="contact-heading" class="ov-card ov-half">
    <h2 id="contact-heading" class="ov-title">{{ __('settings.contact.heading') }}</h2>
    <p class="ov-note ac-hint">{{ __('settings.contact.intro') }}</p>

    @if (in_array($phoneStatus, ['saved', 'cleared'], true))
        <x-account-flash class="ac-flash-in">{{ __('settings.contact.'.$phoneStatus) }}</x-account-flash>
    @endif

    <dl class="ac-facts">
        <div>
            <dt>{{ __('settings.contact.current') }}</dt>
            <dd data-phone-current>{{ $hasPhone ? \App\Support\PhilippinePhone::format($user->phone) : __('settings.contact.none') }}</dd>
        </div>
    </dl>

    <form method="POST" action="{{ route('settings.phone.update') }}" class="ac-form" data-submit-guard>
        @csrf
        @method('PATCH')
        <x-account-field id="phone" name="phone" type="tel" :label="__('settings.contact.field')"
            :value="old('phone', \App\Support\PhilippinePhone::format($user->phone))"
            :hint="__('settings.contact.hint').($hasPhone ? ' '.__('settings.contact.clear_hint') : '')"
            :messages="$errors->getBag('phone')->get('phone')" inputmode="tel" autocomplete="tel" maxlength="25" />

        <div class="mh-actions"><x-account-save :saving="__('settings.contact.saving')">{{ __('settings.contact.save') }}</x-account-save></div>
    </form>
</section>
