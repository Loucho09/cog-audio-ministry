{{-- Page header kicker (PAGE_HEADER_HEADING_BEFORE render hook): the small grey mono line above every page title, like the admin home
     ("ADMIN · COG DASMA"). Pages with breadcrumbs (create, edit, view) show the breadcrumbs as that line instead; list pages hide their
     breadcrumbs and show this. Both rules live in resources/css/filament/admin-skin.css (section 8). --}}
@php
    $user = auth()->user();
    $where = $user?->hasRole('super-admin') ? __('terms.inbox.all_branches') : ($user?->branch?->name ?? '');
@endphp
<p class="cog-page-kicker" data-page-kicker>{{ $where !== '' ? __('terms.admin_home.admin_label', ['where' => mb_strtoupper($where)]) : __('terms.admin_home.admin_panel') }}</p>
