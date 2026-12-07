{{-- The admin overview content column (design lock, docs/design/admin-dashboard/reference), shared by the /admin home
     (filament/pages/overview.blade.php) and /dashboard (dashboard-admin.blade.php). Order: header, pinned, CH 01–04, To do, Services, Recent activity, Duty replies (only when there are any).
     PC (xl): To do | Services + Recent activity stacked. Tablet (md): To do full width, then Services | Recent activity. Phone: one column.
     All data comes from App\Services\AdminHome. V14 (S6b): 16px cards with the soft shadow, pills, one solid-blue hero (the pin),
     big count-up numbers, and one entrance per page (each [data-enter] block fades up in turn; settled under reduced motion). --}}
<div class="mx-auto flex w-full min-w-0 max-w-[72.5rem] flex-col gap-4 md:gap-5 xl:gap-6">
    @include('partials.admin-home.header')
    @include('partials.admin-home.switcher')
    @include('partials.admin-home.pinned')
    @include('partials.admin-home.boxes')

    <div data-enter class="flex flex-col gap-4 md:gap-5 xl:flex-row xl:items-start xl:gap-6">
        @include('partials.admin-home.todo')
        <div class="grid min-w-0 gap-4 md:grid-cols-2 md:items-start xl:flex xl:flex-[2_1_0%] xl:flex-col xl:items-stretch xl:gap-6">
            @include('partials.admin-home.services')
            @include('partials.admin-home.activity')
        </div>
    </div>

    @include('partials.admin-home.replies')
</div>
