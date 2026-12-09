{{-- Security section (brain/Features/recovery-email.md): recovery email status + change form. Its own form (the
     settings form above has one Save button for language, theme and emails). Members and admins (from the Filament user menu).
     Phone: one column, button full width. md+: status left, form right. --}}
@php
    $hasVerified = $user->hasVerifiedRecoveryEmail();
    $pending = $user->pending_recovery_email;
    $securityStatus = session('status') !== 'settings-saved' ? session('status') : null;
@endphp

<x-card look="app" id="security" data-security-section class="mt-6 scroll-mt-24">
    <section aria-labelledby="security-heading" class="grid min-w-0 gap-5 md:grid-cols-2 md:gap-8">
        <div class="min-w-0">
            <p class="t-label text-muted">{{ __('security.settings.recovery_label') }}</p>
            <h2 id="security-heading" class="mt-2 text-lg font-semibold text-text">{{ __('security.settings.heading') }}</h2>
            <p class="mt-1 text-sm text-body">{{ __('security.settings.intro') }}</p>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <dt class="sr-only">{{ __('security.settings.recovery_label') }}</dt>
                    <dd class="font-mono text-text" data-recovery-masked>
                        {{ $hasVerified ? \App\Support\MaskedEmail::mask($user->recovery_email) : __('security.settings.none') }}
                    </dd>
                    <dd>
                        <span class="t-label inline-flex items-center gap-1.5 rounded-full border border-border px-2.5 py-1 {{ $hasVerified ? 'text-primary-dark dark:text-primary' : 'text-muted' }}">
                            <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $hasVerified ? 'bg-signal' : 'bg-muted' }}"></span>
                            {{ $hasVerified ? __('security.settings.verified') : __('security.settings.not_verified') }}
                        </span>
                    </dd>
                </div>
                @if (filled($pending))
                    <div data-recovery-pending>
                        <dt class="sr-only">{{ __('security.settings.pending', ['email' => '']) }}</dt>
                        <dd class="text-body">{{ __('security.settings.pending', ['email' => \App\Support\MaskedEmail::mask($pending)]) }}</dd>
                    </div>
                @endif
            </dl>

            <div class="mt-3 text-sm" aria-live="polite">
                @if ($securityStatus)
                    <p role="status" class="text-primary-dark dark:text-primary">{{ $securityStatus }}</p>
                @endif
                <x-input-error :messages="$errors->get('resend')" />
            </div>

            @if (filled($pending))
                <form method="POST" action="{{ route('security.setup.resend') }}" class="mt-3" data-submit-guard>
                    @csrf
                    <x-button look="app" variant="ghost" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                        <x-loading-label :loading-text="__('security.setup.sending')">{{ __('security.recovery.resend') }}</x-loading-label>
                    </x-button>
                </form>
            @endif
        </div>

        <form method="POST" action="{{ route('settings.recovery-email.update') }}" class="min-w-0 space-y-4" data-submit-guard>
            @csrf
            <h3 class="text-base font-semibold text-text">{{ $hasVerified ? __('security.settings.change') : __('security.settings.add') }}</h3>
            {{-- Hidden username so password managers match the password field to this account. --}}
            <input type="text" autocomplete="username" value="{{ $user->email }}" hidden readonly>

            <div>
                <x-input-label for="recovery_email" :value="__('security.settings.new_label')" />
                <x-text-input id="recovery_email" name="recovery_email" type="email" inputmode="email" autocomplete="email" maxlength="255"
                    :value="old('recovery_email')" required aria-describedby="recovery-email-hint" />
                <p id="recovery-email-hint" class="mt-1 text-sm text-body">{{ __('security.recovery.hint') }}@if ($hasVerified) {{ __('security.settings.old_stays') }}@endif</p>
                <x-input-error :messages="$errors->get('recovery_email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="security_current_password" :value="__('security.settings.current_password')" />
                <x-password-input id="security_current_password" name="current_password" autocomplete="current-password" required aria-describedby="security-password-hint" />
                <p id="security-password-hint" class="mt-1 text-sm text-body">{{ __('security.settings.current_password_hint') }}</p>
                <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
            </div>

            <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                <x-loading-label :loading-text="__('security.setup.sending')">{{ __('security.settings.send') }}</x-loading-label>
            </x-button>
        </form>
    </section>
</x-card>
