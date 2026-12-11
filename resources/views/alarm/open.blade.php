{{-- After "Connect this phone": one link that hands the one-time code to the app. The member taps it; browsers do not always follow such a
     link by themselves. The code works once, so coming back from the app goes on to home (data-leave-to, resources/js/android-app.js).
     Prop: appUrl (App\Support\AndroidApp::connectUrl). --}}
<x-account-page :title="__('alarm.open.title')">
    <section data-enter class="ov-card ov-half">
        <p>{{ __('alarm.open.text') }}</p>
        <div class="mh-actions"><a href="{{ $appUrl }}" data-leave-to="{{ route('dashboard') }}" referrerpolicy="no-referrer" class="ov-btn ov-btn-main">{{ __('alarm.open.button') }}</a></div>
        <p class="ov-note ac-under">{{ __('alarm.open.help', ['minutes' => \App\Services\DutyAlarm::CODE_MINUTES]) }}</p>
        <a href="{{ route('dashboard') }}" class="ov-link ov-more">{{ __('alarm.home') }}</a>
    </section>
</x-account-page>
