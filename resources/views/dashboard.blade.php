{{-- The member home (brain/Features/members-premium-look.md, pictures in docs/design/members-premium). Parts: partials/member-b/*; look:
     resources/css/member-home.css on top of the shared cards and rows (admin-overview.css, admin-head.css).
     The next duty leads, then what needs an answer; the side column holds the admin's message, gear, training and reminders.
     Everything else has its own page in the menu (resources/views/member/page.blade.php, route member.page).
     All data comes from DashboardController and App\Support\MemberHome. --}}
@push('head')
    @vite('resources/css/member-home.css')
@endpush

@php
    $hasTodo = $otherReplies->isNotEmpty() || $home->overdueGear->isNotEmpty();
    $hasCover = $openSwaps->isNotEmpty() || $claimedSwaps->isNotEmpty();
    $card = ['width' => '', 'motion' => 'data-enter'];
@endphp

<x-app-layout :title="__('Dashboard')">
    <div class="ov mh">
        @include('partials.member-b.header')

        @if (session('status'))
            <x-account-flash>{{ session('status') }}</x-account-flash>
        @endif
        @if (session('error'))
            <x-account-flash error>{{ session('error') }}</x-account-flash>
        @endif
        {{-- Errors of the duty and cover forms (who, person, reason). Date, part and note show under their own box in "Days I can't serve". --}}
        @foreach (collect($errors->getMessages())->except(['date', 'part', 'note'])->flatten() as $message)
            <x-account-flash error>{{ $message }}</x-account-flash>
        @endforeach

        {{-- PC: main column and side column. Phone and tablet: one column in this order (duties, side cards, services). --}}
        <div class="mh-cols">
            <div class="mh-main">
                @include('partials.member-b.setup-checklist')
                @include('partials.member-b.next-duty', $card)
                @includeWhen($hasTodo, 'partials.member-b.todo', $card)
                @includeWhen($hasCover, 'partials.member-b.covers', $card)
            </div>

            <div class="mh-side">
                @includeWhen($home->pinned->isNotEmpty(), 'partials.member-b.pinned', $card)
                @includeWhen($home->updates->isNotEmpty(), 'partials.member-b.updates', $card)
                @includeWhen($home->borrowed->isNotEmpty(), 'partials.member-b.gear', $card)
                @include('partials.member-b.basic-training', ['place' => 'top'])
                @include('partials.member-b.volunteer-path')
                <x-phone-push />
                @include('partials.member-b.photo-reminder')
                @include('partials.member-b.recovery-reminder')
                @include('partials.member-b.thanks-received')
                @include('partials.member-b.basic-training', ['place' => 'card'])
                @include('partials.member-b.tiles')
            </div>

            {{-- Every branch's services of the next week, compact (the same card as on My schedule). --}}
            @include('partials.member-b.upcoming-services', ['onHome' => true])
        </div>
    </div>
    <x-walkthrough tour="home" />
</x-app-layout>
