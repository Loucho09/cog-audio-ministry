{{-- /admin home (App\Filament\Pages\Overview), built to the owner's design lock (docs/design/admin-dashboard/reference, 2026-12-04).
     The page draws its own navigation: PC sidebar, tablet icon rail, phone bottom menu. Filament's sidebar and top bar are hidden on this
     page only (resources/css/filament/admin-home.css, loaded only here). Data: App\Services\AdminHome. Utilities: the scoped
     Tailwind build under .cog-admin-home. Dark mode = the `dark` class on <html> (Filament's theme, synced with the site in filament/head). --}}
<div class="cog-admin-home" data-admin-overview>
    <div data-admin-shell class="min-h-screen bg-section text-body md:flex dark:bg-background">
        @if (! $isSuper && $branch === null)
            <p class="m-5 rounded-console border border-dashed border-control bg-background p-6 text-sm text-body">{{ __('No branch is set up yet. Please ask the super admin to add you to a branch.') }}</p>
        @else
            @include('partials.admin-home.sidebar', ['inPanel' => true])
            @include('partials.admin-home.rail', ['inPanel' => true])

            <div class="min-w-0 flex-1 px-5 pb-[calc(6.25rem+env(safe-area-inset-bottom))] pt-[1.125rem] md:px-[1.625rem] md:py-6 xl:px-8 xl:pb-12 xl:pt-7">
                @include('partials.admin-home.main')
            </div>
        @endif
    </div>

    @if ($isSuper || $branch !== null)
        @include('partials.admin-home.bottom-menu')
    @endif
</div>
