{{-- Phone messages on this phone (brain/Features/phone-push.md). variant: "card" = the dashboard offer, "settings" = the "This phone" card.
     Only the browser knows the state, so every state ([data-when]) is here but hidden, and resources/js/phone-push.js shows the right one.
     The dashboard card stays away unless there is something to offer. wire:ignore: the admin overview is a Livewire page.
     Look: admin-overview.css (cards, rows, buttons, "Phone messages"). --}}
@php
    $card = $variant === 'card';
    $messages = [
        'nowOn' => 'now_on', 'nowOff' => 'now_off', 'notAllowed' => 'not_allowed', 'failed' => 'failed', 'tooMany' => 'too_many',
        'testSent' => 'test.sent', 'testNotSent' => 'test.not_sent', 'testGone' => 'test.gone',
    ];
@endphp
<section
    wire:ignore
    data-phone-push="{{ $variant }}"
    data-key="{{ $key }}"
    data-saved="{{ $saved }}"
    data-url="{{ route('phone-push.store', absolute: false) }}"
    data-test-url="{{ route('phone-push.test', absolute: false) }}"
    data-token="{{ csrf_token() }}"
    tabindex="-1"
    @if ($card) hidden aria-label="{{ __('phone_push.settings.label') }}" @else id="phone" aria-labelledby="phone-heading" @endif
    class="ov-card ov-phone"
>
    @if ($card)
        <div class="ov-phone-offer">
            @include('partials.admin-home.ring', ['name' => 'heroicon-o-device-phone-mobile'])
            <div class="ov-row-text">
                <h2 data-when="off blocked" hidden class="ov-row-title">{{ __('phone_push.offer.title') }}</h2>
                <p data-when="off" hidden class="ov-row-hint">{{ __('phone_push.offer.hint') }}</p>
                @include('partials.phone-push-install')
                @include('partials.phone-push-status')
            </div>
            <div data-when="off install" hidden class="ov-phone-actions">
                <button type="button" data-when="off" hidden data-push="on" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('phone_push.turning_on')">{{ __('phone_push.turn_on') }}</x-loading-label></button>
                <button type="button" data-push="later" class="ov-btn">{{ __('phone_push.later') }}</button>
            </div>
        </div>
    @else
        <h2 id="phone-heading" class="ov-title">{{ __('phone_push.settings.heading') }}</h2>
        <p class="ov-note ac-hint">{{ __('phone_push.settings.intro') }}</p>
        <noscript><p class="ov-phone-note">{{ __('phone_push.settings.no_script') }}</p></noscript>

        <dl class="ac-facts">
            <div>
                <dt>{{ __('phone_push.settings.label') }}</dt>
                <dd>
                    <span data-when="checking">{{ __('phone_push.settings.checking') }}</span>
                    <span data-when="on" hidden class="ov-status ov-status-yes">{{ svg('heroicon-o-check', '', ['aria-hidden' => 'true']) }}{{ __('phone_push.settings.on') }}</span>
                    <span data-when="off install" hidden>{{ __('phone_push.settings.off') }}</span>
                    <span data-when="blocked" hidden class="ov-status ov-status-need">{{ svg('heroicon-o-exclamation-circle', '', ['aria-hidden' => 'true']) }}{{ __('phone_push.settings.blocked') }}</span>
                    <span data-when="unsupported" hidden>{{ __('phone_push.settings.unsupported') }}</span>
                </dd>
            </div>
        </dl>

        @include('partials.phone-push-install')
        @include('partials.phone-push-status')

        <div data-when="off" hidden class="mh-actions">
            <button type="button" data-push="on" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('phone_push.turning_on')">{{ __('phone_push.turn_on') }}</x-loading-label></button>
        </div>
        <div data-when="on" hidden class="mh-actions">
            <button type="button" data-push="test" class="group ov-btn"><x-loading-label :loading-text="__('phone_push.test.sending')">{{ __('phone_push.test.send') }}</x-loading-label></button>
            <button type="button" data-push="off" class="group ov-btn"><x-loading-label :loading-text="__('phone_push.turning_off')">{{ __('phone_push.turn_off') }}</x-loading-label></button>
        </div>
    @endif

    @foreach ($messages as $name => $line)
        <template data-message="{{ $name }}">{{ __('phone_push.'.$line) }}</template>
    @endforeach
</section>
