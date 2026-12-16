{{-- Church arrival welcome on the website (brain/Features/arrival-alerts.md, resources/js/arrival-check.js). For the iPhone home-screen app and
     phone browsers: while a page is open and location is already allowed, the phone compares where it is with the church areas below by itself,
     and only "arrived at church X" goes to the site. Never runs in the Android or iPhone app (they watch on their own), never asks for location
     by itself (only "Allow location" in Settings does), and outputs nothing while the member has arrival alerts off. --}}
@php
    $user = auth()->user();
    $check = $user ? \App\Services\ArrivalAlerts::areasFor($user) : ['on' => false, 'areas' => []];
@endphp
@if ($check['on'] && $check['areas'] !== [])
    <div
        data-arrival-check
        data-url="{{ route('arrival.web') }}"
        data-areas='@json($check['areas'])'
        data-app="{{ 'android-app://'.config('ministry.android.package') }}"
    >
        <div
            data-arrival-pop
            hidden
            role="status"
            aria-live="polite"
            class="fixed inset-x-4 bottom-[calc(6.5rem+env(safe-area-inset-bottom))] z-modal mx-auto max-w-md rounded-card border border-border bg-surface p-4 text-text shadow-lift sm:bottom-6"
        >
            <p class="font-semibold" data-arrival-title></p>
            <p class="mt-1 text-sm text-muted" data-arrival-message></p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="#" hidden class="ov-btn ov-btn-main" data-arrival-link>{{ __('arrival.web.open') }}</a>
                <button type="button" class="ov-btn" data-arrival-close>{{ __('arrival.web.close') }}</button>
            </div>
        </div>
    </div>
@endif
