{{-- Inside every panel page header, before the title (PAGE_HEADER_HEADING_BEFORE render hook): the big number (list pages and Reports,
     App\Support\PageNumber) and the small blue line with the branch. The hook renders inside the page's Livewire component, so the number
     follows the tab, filters and search. Pages with breadcrumbs (create, edit, view) show the breadcrumbs as the small line instead.
     Look: resources/css/admin-head.css. --}}
@php
    $user = auth()->user();
    $where = $user?->hasRole('super-admin') ? __('terms.inbox.all_branches') : ($user?->branch?->name ?? '');
    $page = \Livewire\Livewire::current();
    $number = \App\Support\PageNumber::for($page);
    // Reports already says its number in the first box, so only lists get words for screen readers.
    $label = $page instanceof \Filament\Resources\Pages\ListRecords ? trans_choice('terms.admin_home.rows', $number, ['count' => $number]) : null;
@endphp
@if ($number !== null)
    <x-admin-number :value="$number" :label="$label" />
@endif
@if ($where !== '')
    <p class="cog-page-kicker" data-page-kicker>{{ mb_strtoupper($where) }}</p>
@endif
