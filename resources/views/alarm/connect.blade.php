{{-- "Connect this phone?" (brain/Features/android-app.md). The Android app opens it with a challenge. Without a good one there is nothing to
     connect, so the page says where to start. Prop: challenge (string or null). --}}
<x-account-page :title="$challenge === null ? __('alarm.from_app.title') : __('alarm.connect.title')">
    <section data-enter class="ov-card ov-half">
        @if ($challenge === null)
            <p>{{ __('alarm.from_app.text') }}</p>
            <div class="mh-actions"><a href="{{ route('dashboard') }}" class="ov-btn">{{ __('alarm.home') }}</a></div>
        @else
            <p>{{ __('alarm.connect.text') }}</p>
            <p class="ov-note ac-hint">{{ __('alarm.connect.who', ['name' => auth()->user()->name]) }}</p>
            <form method="POST" action="{{ route('alarm.connect.store') }}" data-submit-guard class="mh-actions">
                @csrf
                <input type="hidden" name="challenge" value="{{ $challenge }}">
                <button type="submit" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('alarm.connect.busy')">{{ __('alarm.connect.button') }}</x-loading-label></button>
            </form>
        @endif
    </section>
</x-account-page>
