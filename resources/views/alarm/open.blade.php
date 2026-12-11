{{-- After "Connect this phone": one link that hands the one-time code to the app. The member taps it; browsers do not always follow such a
     link by themselves. Prop: appUrl (App\Support\AndroidApp::connectUrl). --}}
<x-account-page :title="__('alarm.open.title')">
    <section data-enter class="ov-card ov-half">
        <p>{{ __('alarm.open.text') }}</p>
        <div class="mh-actions"><a href="{{ $appUrl }}" referrerpolicy="no-referrer" class="ov-btn ov-btn-main">{{ __('alarm.open.button') }}</a></div>
        <p class="ov-note ac-under">{{ __('alarm.open.help', ['minutes' => \App\Services\DutyAlarm::CODE_MINUTES]) }}</p>
    </section>
</x-account-page>
