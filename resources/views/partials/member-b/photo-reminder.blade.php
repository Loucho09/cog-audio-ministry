{{-- Profile photo reminder (App\Support\PhotoReminder): shown until the member adds a photo. One action: "Add photo" opens Profile. --}}
@if (\App\Support\PhotoReminder::needed(auth()->user()))
    <section aria-label="{{ __('terms.photo_reminder.label') }}" data-photo-reminder data-enter class="ov-card">
        <div class="ov-row">
            @include('partials.admin-home.ring', ['name' => 'heroicon-o-camera'])
            <div class="ov-row-text">
                <p class="mh-mono mh-caps">{{ __('terms.photo_reminder.label') }}</p>
                <p class="ov-row-title">{{ __('terms.photo_reminder.title') }}</p>
                <p class="ov-note">{{ __('terms.photo_reminder.why') }}</p>
            </div>
            <a href="{{ route('profile.edit') }}#photo" class="ov-btn ov-row-btn" data-photo-reminder-link>{{ __('terms.photo_reminder.add') }}</a>
        </div>
    </section>
@endif
