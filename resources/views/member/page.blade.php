{{-- A member page in the menu (route member.page, DashboardController::page). Same cards and data as the member home
     (partials/member-b/*); the home keeps only what needs the member now. $page is one of DashboardController::PAGES. --}}
@push('head')
    @vite('resources/css/member-home.css')
@endpush

<x-app-layout :title="__('member_pages.'.$page.'.title')">
    <div class="ov mh" data-member-page="{{ $page }}">
        <div data-enter class="cog-head">
            <div class="cog-head-main">
                <h1 class="cog-head-title">{{ __('member_pages.'.$page.'.title') }}</h1>
                <p class="cog-head-sub">{{ __('member_pages.'.$page.'.lead') }}</p>
            </div>
            @includeWhen($page === 'duties', 'partials.member-b.numbers')
        </div>

        @if (session('status'))
            <x-account-flash>{{ session('status') }}</x-account-flash>
        @endif
        @if (session('error'))
            <x-account-flash error>{{ session('error') }}</x-account-flash>
        @endif
        @foreach (collect($errors->getMessages())->except(['date', 'part', 'note'])->flatten() as $message)
            <x-account-flash error>{{ $message }}</x-account-flash>
        @endforeach

        @switch($page)
            @case('duties')
                <div class="mh-cols">
                    <div class="mh-main">
                        @include('partials.member-b.duties')
                    </div>
                    <div class="mh-side">
                        @include('partials.member-b.cover-requests')
                        @include('partials.member-b.thanks-teammates')
                    </div>
                    <div class="mh-main">
                        @include('partials.member-b.upcoming-services')
                        @include('partials.member-b.served-history')
                    </div>
                </div>
                @break
            @case('days-off')
                @include('partials.member-b.availability')
                @break
            @case('training')
                    @include('partials.member-b.training', ['width' => '', 'motion' => 'data-enter'])
                @break
            @case('announcements')
                    @include('partials.member-b.announcements', ['width' => '', 'motion' => 'data-enter'])
                @break
            @case('invite')
                @include('partials.member-b.invite')
                @break
            @case('branch')
                @include('partials.member-b.branch')
                @include('partials.member-b.thanks-wall')
                @break
            @default
                @include('partials.member-b.shortcuts')
        @endswitch
    </div>
</x-app-layout>
