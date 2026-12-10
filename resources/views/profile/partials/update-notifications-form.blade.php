<div class="ov-card-head">
    <h2 id="emails-heading" class="ov-title">{{ __('Notifications') }}</h2>
</div>
<p class="ov-note ov-card-sub">{{ __('Choose whether we also send duty updates to your email.') }}</p>

<form method="post" action="{{ route('profile.notifications.update') }}" class="ac-form" data-submit-guard>
    @csrf
    @method('patch')

    {{-- No hidden 0: an unticked switch sends nothing, which the controller reads as "off". --}}
    <div>
        <x-toggle-row
            id="email_notifications"
            name="email_notifications"
            icon="mail"
            :title="__('Email me about my duties (new duties, covers, reminders)')"
            :description="__('You will always see notifications in the app (the bell).')"
            :checked="(bool) old('email_notifications', $user->email_notifications)"
        />
        <x-input-error :messages="$errors->get('email_notifications')" class="mh-error" />
    </div>

    <div class="mh-actions"><x-account-save :saving="__('Saving…')">{{ __('Save') }}</x-account-save></div>
</form>
