{{-- Sidebar, above the menu: "ADMIN · BRANCH" (own branch for a branch admin, "ALL BRANCHES" for the super admin), like the
     /dashboard header. Styled by .cog-admin-where in resources/css/filament/admin-skin.css. --}}
@php
    $user = auth()->user();
    $where = $user?->hasRole('super-admin') ? __('terms.inbox.all_branches') : ($user?->branch?->name ?? '');
@endphp
@if ($where !== '')
    <p class="cog-admin-where" data-admin-where>{{ __('terms.admin_home.admin_label', ['where' => mb_strtoupper($where)]) }}</p>
@endif
