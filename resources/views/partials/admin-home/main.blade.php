{{-- The admin Overview (accounts Platinum S4, docs/design/accounts-platinum/FINAL.md), shared by the /admin home (filament/pages/overview.blade.php)
     and /dashboard (dashboard-admin.blade.php). Look: resources/css/admin-overview.css (the .ov-admin part at its end gives it the member pages' look). All data comes from App\Services\AdminHome.
     From 1024px: number boxes; To do | This week; Recent activity (1/3) | Pinned (2/3); Duty replies. Tablet: only activity | pinned side by side.
     Phone: one column in this order. Each [data-enter] block fades up once (settled under reduced motion). --}}
<div class="ov ov-admin">
    @include('partials.admin-home.header')
    @include('partials.admin-home.switcher')
    @include('partials.admin-home.boxes')
    @include('partials.admin-home.todo')
    @include('partials.admin-home.services')
    <x-phone-push />
    @include('partials.admin-home.activity')
    @include('partials.admin-home.pinned')
    @include('partials.admin-home.replies')
</div>
