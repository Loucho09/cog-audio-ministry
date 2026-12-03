{{-- Sidebar top (SIDEBAR_LOGO_AFTER render hook), as in desktop-1440.png: "COG Audio Ministry" in bold, then mono "ADMIN · BRANCH"
     (own branch for a branch admin, "ALL BRANCHES" for the super admin). No logo square here (the login page keeps the logo).
     Styled by .cog-admin-brand in resources/css/filament/admin-skin.css. --}}
@php
    $user = auth()->user();
    $where = $user?->hasRole('super-admin') ? __('terms.inbox.all_branches') : ($user?->branch?->name ?? '');
@endphp
<a href="{{ \App\Filament\Pages\Overview::getUrl() }}" class="cog-admin-brand" data-admin-brand>
    <span class="cog-admin-brand-name">{{ config('ministry.name') }}</span>
    @if ($where !== '')
        <span class="cog-admin-where" data-admin-where>{{ __('terms.admin_home.admin_label', ['where' => mb_strtoupper($where)]) }}</span>
    @endif
</a>
