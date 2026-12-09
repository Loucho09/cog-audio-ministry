{{-- Contact number (brain/Features/member-phone.md): optional Philippine mobile, contact only (no texts, no sign-in).
     Its own form, like the Security card. Phone: one column, button full width. md+: current number left, form right.
     Empty + Save removes the number. Errors use their own "phone" bag. --}}
@php
    $phoneErrors = $errors->getBag('phone')->get('phone');
    $phoneStatus = session('phone_status');
    $hasPhone = filled($user->phone);
@endphp

<x-card look="app" id="contact" data-contact-section class="mt-6 scroll-mt-24">
    <section aria-labelledby="contact-heading" class="grid min-w-0 gap-5 md:grid-cols-2 md:gap-8">
        <div class="min-w-0">
            <p class="t-label text-muted">{{ __('settings.contact.label') }}</p>
            <h2 id="contact-heading" class="mt-2 text-lg font-semibold text-text">{{ __('settings.contact.heading') }}</h2>
            <p class="mt-1 text-sm text-body">{{ __('settings.contact.intro') }}</p>

            <dl class="mt-4 text-sm">
                <dt class="sr-only">{{ __('settings.contact.current') }}</dt>
                <dd class="font-mono {{ $hasPhone ? 'text-text' : 'text-muted' }}" data-phone-current>
                    {{ $hasPhone ? \App\Support\PhilippinePhone::format($user->phone) : __('settings.contact.none') }}
                </dd>
            </dl>

            <div class="mt-3 text-sm" aria-live="polite">
                @if (in_array($phoneStatus, ['saved', 'cleared'], true))
                    <p role="status" class="text-primary-dark dark:text-primary">{{ __('settings.contact.'.$phoneStatus) }}</p>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('settings.phone.update') }}" class="min-w-0 space-y-4" data-submit-guard>
            @csrf
            @method('PATCH')

            <div>
                <x-input-label for="phone" :value="__('settings.contact.field')" />
                <x-text-input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="25"
                    :value="old('phone', \App\Support\PhilippinePhone::format($user->phone))"
                    :aria-describedby="$phoneErrors ? 'phone-hint phone-error' : 'phone-hint'" :aria-invalid="$phoneErrors ? 'true' : null" />
                <p id="phone-hint" class="mt-1 text-sm text-body">{{ __('settings.contact.hint') }}@if ($hasPhone) {{ __('settings.contact.clear_hint') }}@endif</p>
                <x-input-error id="phone-error" :messages="$phoneErrors" class="mt-2" />
            </div>

            <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                <x-loading-label :loading-text="__('settings.contact.saving')">{{ __('settings.contact.save') }}</x-loading-label>
            </x-button>
        </form>
    </section>
</x-card>
