<x-app-layout :title="__('Dashboard')" :bell="false" :wide="true">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- Admin home. PC (lg+): sidebar + one column of content, max about 1160px. Below lg: a simple single column (tablet rail and phone menu come next).
         Each block is its own partial so the smaller layouts can rearrange them. Every number comes from AdminOverview / AdminTodo / AnnouncementPins. --}}
    @if (! $isSuper && $branch === null)
        <p class="rounded-console border border-dashed border-control bg-background p-6 text-sm text-body">{{ __('No branch is set up yet. Please ask the super admin to add you to a branch.') }}</p>
    @else
    <div class="lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:items-start lg:gap-8">
        @include('partials.admin-home.sidebar')

        <div class="mx-auto flex w-full min-w-0 max-w-[72.5rem] flex-col gap-[1.375rem]">
            @include('partials.admin-home.header')
            @include('partials.admin-home.switcher')
            @include('partials.admin-home.pinned')
            @include('partials.admin-home.boxes')

            <div class="flex flex-col gap-[1.375rem] lg:grid lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:items-start">
                @include('partials.admin-home.todo')
                <div class="flex min-w-0 flex-col gap-[1.375rem]">
                    @include('partials.admin-home.services')
                    @include('partials.admin-home.activity')
                </div>
            </div>

            {{-- Admins also borrow gear and scan it; the card is always shown so "Scan gear" stays one tap away. --}}
            @include('partials.dashboard-borrowed', ['card' => 'rounded-console border border-border bg-surface p-5'])
        </div>
    </div>
    @endif
</x-app-layout>
