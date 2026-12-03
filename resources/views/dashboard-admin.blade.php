<x-app-layout :title="__('Dashboard')" :bell="false" :wide="true">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- Admin overview on /dashboard: the same partials as the /admin home (filament/pages/overview.blade.php, design lock), below the site navbar.
         Phone: one column + fixed bottom menu (bottom padding keeps it off the content). Tablet (md): icon rail. PC (xl): sidebar. --}}
    @if (! $isSuper && $branch === null)
        <p class="rounded-console border border-dashed border-control bg-background p-6 text-sm text-body">{{ __('No branch is set up yet. Please ask the super admin to add you to a branch.') }}</p>
    @else
    <div class="pb-[calc(6.25rem+env(safe-area-inset-bottom))] md:flex md:items-start md:gap-6 md:pb-0 xl:gap-8">
        @include('partials.admin-home.sidebar')
        @include('partials.admin-home.rail')

        <div class="min-w-0 flex-1">
            @include('partials.admin-home.main')

            {{-- /dashboard only (not part of the locked /admin home): the admin's own borrowed gear, so "Scan gear" stays one tap away. --}}
            <div class="mx-auto mt-4 max-w-[72.5rem] md:mt-5 xl:mt-[1.375rem]">
                @include('partials.dashboard-borrowed', ['card' => 'rounded-console border border-border bg-surface p-5'])
            </div>
        </div>
    </div>

    @include('partials.admin-home.bottom-menu')
    @endif
</x-app-layout>
