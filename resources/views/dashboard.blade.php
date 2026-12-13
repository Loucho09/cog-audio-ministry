{{-- The member home (accounts Platinum S6, docs/design/accounts-platinum/FINAL.md). Parts: partials/member-b/*; look: the cards, rows and
     buttons of the admin Overview (resources/css/admin-overview.css, admin-head.css) plus resources/css/member-home.css.
     Order = importance: duties to answer, the next duty, cover, the admin's message and gear, then news, numbers and the rest.
     A card without content leaves its row, and the cards that stay share the width, so no row has an empty hole.
     All data comes from DashboardController and App\Support\MemberHome. --}}
@push('head')
    @vite('resources/css/member-home.css')
@endpush

@php
    $hasTodo = $otherReplies->isNotEmpty() || $home->overdueGear->isNotEmpty();
    $hasCover = $openSwaps->isNotEmpty() || $claimedSwaps->isNotEmpty();
    $hasWeek = $home->week->isNotEmpty();

    // First row: the next duty and the card that matters most beside it. Duties to answer go first when the next duty needs no answer.
    $first = match (true) {
        $otherReplies->isNotEmpty() && ! $nextNeedsReply => ['todo', 'next-duty'],
        $hasCover => ['next-duty', 'covers'],
        $hasTodo => ['next-duty', 'todo'],
        $nextDuty === null => ['next-duty', 'covers'],
        $hasWeek => ['next-duty', 'week'],
        default => ['next-duty'],
    };
    $rest = fn (array $cards) => array_values(array_diff(array_keys(array_filter($cards)), $first));

    $top = array_filter([
        $first,
        $rest(['todo' => $hasTodo, 'covers' => $hasCover]),
        $rest(['pinned' => $home->pinned->isNotEmpty(), 'gear' => $home->borrowed->isNotEmpty()]),
    ]);
    $hasNews = $home->announcements->isNotEmpty();
    $news = $rest(['updates' => $home->updates->isNotEmpty(), 'week' => $hasWeek, 'announcements' => $hasNews]);

    // Cards that only say "nothing right now" share a row further down; a short training list joins them.
    $quiet = $rest(['week' => ! $hasWeek, 'announcements' => ! $hasNews, 'covers' => ! $hasCover, 'training' => $trainingSkills->count() < 3]);

    // Width of a card by the number of cards in its row (one = the full row). The admin's message is wider than the gear.
    $width = fn (string $card, array $row) => match (true) {
        count($row) === 1 => '',
        $row === ['pinned', 'gear'] => $card === 'pinned' ? 'ov-two-thirds' : 'ov-third',
        count($row) === 3 => $card === $row[0] ? 'mh-third-first' : 'ov-third',
        default => 'ov-half',
    };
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

        @foreach ($top as $row)
            @foreach ($row as $card)
                @include('partials.member-b.'.$card, ['width' => $width($card, $row), 'motion' => 'data-enter'])
            @endforeach
        @endforeach

        <x-phone-push />
        @include('partials.member-b.setup-checklist')
        @include('partials.member-b.volunteer-path')
        @include('partials.member-b.photo-reminder')
        @include('partials.member-b.recovery-reminder')

        @foreach ($news as $card)
            @include('partials.member-b.'.$card, ['width' => $width($card, $news), 'motion' => 'data-enter'])
        @endforeach

        @include('partials.member-b.numbers')
        @include('partials.member-b.duties')
        @include('partials.member-b.availability')

        @foreach ($quiet as $card)
            @include('partials.member-b.'.$card, ['width' => $width($card, $quiet), 'motion' => 'data-reveal'])
        @endforeach

        @if (! in_array('training', $quiet, true))
            @include('partials.member-b.training', ['width' => '', 'motion' => 'data-reveal'])
        @endif

        @include('partials.member-b.upcoming-services')
        @include('partials.member-b.branch')
        @include('partials.member-b.invite')
        @include('partials.member-b.shortcuts')
    </div>
</x-app-layout>
