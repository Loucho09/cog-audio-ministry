{{-- iPhone steps (components/phone-push.blade.php): Apple only allows messages for a site opened from the home screen. --}}
<div data-when="install" hidden>
    <h{{ $card ? 2 : 3 }} class="ov-row-title">{{ __('phone_push.install.title') }}</h{{ $card ? 2 : 3 }}>
    <ol class="ov-phone-steps">
        <li>{{ __('phone_push.install.share') }}</li>
        <li>{{ __('phone_push.install.open') }}</li>
        <li>{{ __('phone_push.install.turn_on') }}</li>
    </ol>
    <p class="ov-row-hint">{{ __('phone_push.install.version') }}</p>
</div>
