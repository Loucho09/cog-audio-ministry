{{-- /admin home (App\Filament\Pages\Overview), built to the owner's design lock (docs/design/admin-dashboard/reference, 2026-12-04).
     The navigation is the one admin nav (x-admin-nav) that the panel renders on every page (BODY_START render hook), so this view is
     content only. Filament's page header is hidden on this page (resources/css/filament/admin-home.css). Data: App\Services\AdminHome.
     Utilities: the scoped Tailwind build under .cog-admin-home. Dark mode = the `dark` class on <html> (synced with the site in filament/head). --}}
<div class="cog-admin-home" data-admin-overview>
    <x-admin-welcome />
    <div data-admin-shell class="text-body">
        @if (! $isSuper && $branch === null)
            <p class="rounded-card border border-dashed border-control bg-surface p-6 text-sm text-body">{{ __('No branch is set up yet. Please ask the super admin to add you to a branch.') }}</p>
        @else
            @include('partials.admin-home.main')
        @endif
    </div>
</div>
