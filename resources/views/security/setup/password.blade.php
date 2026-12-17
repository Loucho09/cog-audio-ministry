{{-- "Secure your account" step 1: the member's first own password (in this app accounts come from an approved application,
     so this is the "create your password" step). Racket string card: brain/Features/racket-string-login.md. --}}
@php($min = \App\Http\Requests\Security\SetOwnPasswordRequest::MIN_LENGTH)
<x-guest-layout :title="__('security.setup.title')" :immersive="true" :racket="true">
    <div
        class="rk-card"
        data-racket
        x-ignore
        x-data="racketField({ mode: 'new', min: {{ $min }}, text: @js([
            'empty' => __('auth.racket.hint_empty', ['min' => $min]),
            'weak' => __('auth.racket.hint_weak'),
            'weakOne' => __('auth.racket.hint_weak_one'),
            'common' => __('auth.racket.hint_common'),
            'strong' => __('auth.racket.hint_strong'),
            'thrownShort' => __('auth.racket.thrown_short'),
            'thrownCommon' => __('auth.racket.thrown_common'),
            'done' => __('auth.racket.password_saved'),
            'failed' => __('auth.racket.thrown_common'),
        ]) })"
    >
        <div class="rk-fade">
            @include('security.partials.steps', ['current' => 1])
        </div>

        <header class="rk-head rk-fade">
            <span class="rk-tile"><x-site.logo /></span>
            <div>
                <h1 id="page-title" class="rk-title">{{ __('security.password.heading') }}</h1>
                <p class="rk-sub">{{ __('security.password.intro') }}</p>
            </div>
        </header>
        <p class="rk-sub rk-fade">{{ __('auth.why_own_password_forced') }}</p>

        <form method="POST" action="{{ route('security.setup.password') }}" class="rk-form" data-submit-guard x-on:submit="submit($event)">
            @csrf
            {{-- Hidden username so password managers know which account this password is for (no name: not submitted). --}}
            <input type="text" autocomplete="username" value="{{ $user->email }}" hidden readonly>

            <div class="rk-fade">
                <x-immersive.password-field
                    id="current_password"
                    name="current_password"
                    :label="__('security.password.current')"
                    autocomplete="current-password"
                    :messages="$errors->get('current_password')"
                    required
                    autofocus
                />
                <p class="imm-login-error" x-show="errors.current_password" x-text="errors.current_password?.[0]" x-cloak></p>
            </div>

            <x-immersive.racket-password
                id="password"
                name="password"
                :label="__('security.password.new')"
                autocomplete="new-password"
                :hint="__('auth.racket.hint_empty', ['min' => $min])"
                :messages="$errors->get('password')"
                required
            />

            <div class="rk-fade">
                <x-immersive.password-field
                    id="password_confirmation"
                    name="password_confirmation"
                    :label="__('security.password.confirm')"
                    autocomplete="new-password"
                    :messages="$errors->get('password_confirmation')"
                    required
                />
            </div>

            <button type="submit" class="rk-submit group">
                <span x-show="state !== 'done'">
                    <x-loading-label :loading-text="__('security.setup.saving')">{{ __('security.password.save') }}</x-loading-label>
                </span>
                <span x-show="state === 'done'" x-cloak>{{ __('auth.racket.password_saved') }}</span>
            </button>
        </form>

        <div class="rk-foot rk-fade">
            @include('security.partials.logout')
        </div>
    </div>
</x-guest-layout>
