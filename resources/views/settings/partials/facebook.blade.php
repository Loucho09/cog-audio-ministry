{{-- Facebook profile link (brain/Features/facebook-profile-link.md): copied from the join application, editable here.
     Its own form, like the contact card. Empty + Save removes the link. Errors use their own "facebook" bag. --}}
@php
    $facebookStatus = session('facebook_status');
    $hasFacebook = filled($user->facebook_url);
@endphp

<section id="facebook" data-facebook-section aria-labelledby="facebook-heading" class="ov-card ov-half">
    <h2 id="facebook-heading" class="ov-title">{{ __('settings.facebook.heading') }}</h2>
    <p class="ov-note ac-hint">{{ __('settings.facebook.intro') }}</p>

    @if (in_array($facebookStatus, ['saved', 'cleared'], true))
        <x-account-flash class="ac-flash-in">{{ __('settings.facebook.'.$facebookStatus) }}</x-account-flash>
    @endif

    <dl class="ac-facts">
        <div>
            <dt>{{ __('settings.facebook.current') }}</dt>
            <dd data-facebook-current>
                @if ($hasFacebook && str_starts_with($user->facebook_url, 'https://'))
                    <a href="{{ $user->facebook_url }}" target="_blank" rel="noopener noreferrer nofollow" class="underline">{{ __('settings.facebook.open') }}</a>
                @else
                    {{ __('settings.facebook.none') }}
                @endif
            </dd>
        </div>
    </dl>

    <form method="POST" action="{{ route('settings.facebook.update') }}" class="ac-form" data-submit-guard>
        @csrf
        @method('PATCH')
        <x-account-field id="facebook_url" name="facebook_url" type="url" :label="__('settings.facebook.field')"
            :value="old('facebook_url', $user->facebook_url)"
            :hint="__('settings.facebook.hint').($hasFacebook ? ' '.__('settings.facebook.clear_hint') : '')"
            :messages="$errors->getBag('facebook')->get('facebook_url')" inputmode="url" autocomplete="url" maxlength="255" />

        <div class="mh-actions"><x-account-save :saving="__('settings.facebook.saving')">{{ __('settings.facebook.save') }}</x-account-save></div>
    </form>
</section>
