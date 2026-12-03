{{-- /admin home (App\Filament\Pages\Overview), built to the owner's design lock (docs/design/admin-dashboard/reference, 2026-12-04).
     The page draws its own navigation with x-admin-shell (the same shell as every admin Blade page). Filament's sidebar and top bar are
     hidden on this page only (resources/css/filament/admin-home.css, loaded only here). Data: App\Services\AdminHome. Utilities: the scoped
     Tailwind build under .cog-admin-home. Dark mode = the `dark` class on <html> (Filament's theme, synced with the site in filament/head). --}}
<div class="cog-admin-home" data-admin-overview>
    @if (! $isSuper && $branch === null)
        <div data-admin-shell class="min-h-screen bg-section dark:bg-background">
            <p class="m-5 rounded-console border border-dashed border-control bg-background p-6 text-sm text-body">{{ __('No branch is set up yet. Please ask the super admin to add you to a branch.') }}</p>
        </div>
    @else
        <x-admin-shell :nav="$nav">
            @include('partials.admin-home.main')
        </x-admin-shell>
    @endif
</div>
