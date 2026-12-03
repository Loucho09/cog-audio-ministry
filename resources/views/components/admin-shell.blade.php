@props(['nav'])
{{-- The admin shell (design lock, docs/design/admin-dashboard/reference): PC sidebar (xl), tablet icon rail (md to xl), phone bottom menu,
     around one content column. Used by the /admin home (filament/pages/overview) and every admin Blade page (x-admin-layout: /dashboard, /roster).
     $nav = App\Services\AdminHome::nav() (current item, links, counts). The content keeps bottom padding on phones so the menu never covers it. --}}
<div data-admin-shell class="min-h-screen bg-section text-body md:flex dark:bg-background">
    @include('partials.admin-home.sidebar', ['nav' => $nav])
    @include('partials.admin-home.rail', ['nav' => $nav])

    <div {{ $attributes->merge(['class' => 'min-w-0 flex-1 px-5 pb-[calc(6.25rem+env(safe-area-inset-bottom))] pt-[1.125rem] md:px-[1.625rem] md:py-6 xl:px-8 xl:pb-12 xl:pt-7']) }}>
        {{ $slot }}
    </div>
</div>

@include('partials.admin-home.bottom-menu', ['nav' => $nav])
