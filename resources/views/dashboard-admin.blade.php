{{-- Admin overview on /dashboard: the same content as the /admin home inside the same admin shell (x-admin-layout, no member navbar). --}}
@if (! $isSuper && $branch === null)
    <x-app-layout :title="__('Dashboard')">
        <div class="ov">
            <section class="ov-card"><p class="ov-empty">{{ __('No branch is set up yet. Please ask the super admin to add you to a branch.') }}</p></section>
        </div>
    </x-app-layout>
@else
    <x-admin-layout :title="__('Dashboard')" :nav="$nav" body-class="cog-platinum">
        <x-auth-session-status class="mb-4" :status="session('status')" />

        @include('partials.admin-home.main')
    </x-admin-layout>
@endif
