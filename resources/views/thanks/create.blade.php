{{-- "Say thanks" (ThankYouNoteController::create): one short note to a member. $recipient, $event (the service both served, or null). --}}
<x-account-page :title="__('thanks.form_title')" :sub="__('thanks.form_lead', ['name' => $recipient->name])">
    <section aria-labelledby="thanks-form-heading" class="ov-card ov-half">
        <h2 id="thanks-form-heading" class="ov-title">{{ __('thanks.say_thanks_to', ['name' => $recipient->name]) }}</h2>
        @if ($event)
            <p class="ov-note ac-hint">{{ __('thanks.served_at', ['event' => $event->name, 'when' => $event->starts_at->timezone(config('app.timezone'))->format('D, M j')]) }}</p>
        @endif

        <form method="POST" action="{{ route('thanks.store') }}" class="ac-form" data-submit-guard
            x-data="{ left: {{ \App\Models\ThankYouNote::MAX_LENGTH }} - @js(old('body', '')).length }">
            @csrf
            <input type="hidden" name="to" value="{{ $recipient->id }}">
            @if ($event)
                <input type="hidden" name="event" value="{{ $event->id }}">
            @endif
            <div class="ac-field">
                <label for="thanks-body" class="mh-label">{{ __('thanks.body_label') }}</label>
                <textarea id="thanks-body" name="body" rows="4" maxlength="{{ \App\Models\ThankYouNote::MAX_LENGTH }}" required
                    class="mh-field" aria-describedby="thanks-body-hint @error('body') thanks-body-error @enderror"
                    x-on:input="left = {{ \App\Models\ThankYouNote::MAX_LENGTH }} - $el.value.length"
                    @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
                <p id="thanks-body-hint" class="ov-note">{{ __('thanks.body_hint', ['max' => \App\Models\ThankYouNote::MAX_LENGTH]) }}
                    <span x-cloak aria-live="polite" x-text="'· ' + @js(__('thanks.chars_left', ['count' => '__N__'])).replace('__N__', left)"></span></p>
                @error('body')
                    <div id="thanks-body-error" role="alert" class="mh-error"><p>{{ $message }}</p></div>
                @enderror
            </div>
            <div class="mh-actions">
                <x-account-save :saving="__('thanks.sending')">{{ __('thanks.send') }}</x-account-save>
                <a href="{{ route('member.page', 'duties') }}" class="ov-btn">{{ __('thanks.cancel') }}</a>
            </div>
        </form>
    </section>
</x-account-page>
