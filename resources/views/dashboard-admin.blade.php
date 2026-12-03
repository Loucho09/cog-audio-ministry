<x-app-layout :title="__('Dashboard')" :bell="false" :wide="true">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- Admin home, one set of partials for every size. Phone (below md): one column, fixed bottom menu, bottom padding keeps it off the content.
         Tablet (md to lg): icon rail, number boxes in one row, To do full width, then Services | Activity. PC (lg+): sidebar, To do | Services and Activity, max about 1160px.
         Each block is its own partial so the layouts can rearrange them. Every number comes from AdminOverview / AdminTodo / AnnouncementPins. --}}
    @if (! $isSuper && $branch === null)
        <p class="rounded-console border border-dashed border-control bg-background p-6 text-sm text-body">{{ __('No branch is set up yet. Please ask the super admin to add you to a branch.') }}</p>
    @else
    <div class="pb-[calc(6rem+env(safe-area-inset-bottom))] md:grid md:grid-cols-[6rem_minmax(0,1fr)] md:items-start md:gap-6 md:pb-0 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-8">
        @include('partials.admin-home.sidebar')
        @include('partials.admin-home.rail')

        <div class="mx-auto flex w-full min-w-0 max-w-[72.5rem] flex-col gap-[1.375rem]">
            @include('partials.admin-home.header')
            @include('partials.admin-home.switcher')
            @include('partials.admin-home.pinned')
            @include('partials.admin-home.boxes')

            <div class="flex flex-col gap-[1.375rem] lg:grid lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:items-start">
                @include('partials.admin-home.todo')
                <div class="grid min-w-0 gap-[1.375rem] md:grid-cols-2 md:items-start lg:grid-cols-1 lg:col-start-2">
                    @include('partials.admin-home.services')
                    @include('partials.admin-home.activity')
                </div>
            </div>

            {{-- Admins also borrow gear and scan it; the card is always shown so "Scan gear" stays one tap away. --}}
            @include('partials.dashboard-borrowed', ['card' => 'rounded-console border border-border bg-surface p-5'])
        </div>
    </div>

    @include('partials.admin-home.bottom-menu')
    @endif
</x-app-layout>
