{{-- Member home header: "Good afternoon, Juan" and one line on what needs the member (how many duties to answer, else MemberHome's title). $greeting comes from DashboardController. --}}
@php
    $fullName = trim(auth()->user()->name);
    $firstName = \Illuminate\Support\Str::before($fullName, ' ') ?: $fullName;
    $firstName = rtrim($firstName, '.'); // "Prof." ends the greeting sentence with one dot
    // Duties to answer first (as in the mockup), else the page title: how much there is to do, or "all set".
    $rest = $home->replyCount > 0
        ? trans_choice('terms.home.reply_count', $home->replyCount, ['count' => $home->replyCount])
        : $home->title;
@endphp
<header data-enter class="cog-head mh-hello">
    <div class="cog-head-main">
        <h1 class="cog-head-title">{{ __('terms.home.hello', ['greeting' => __($greeting), 'name' => $firstName]) }}</h1>
        <p class="cog-head-sub">{{ $rest }}</p>
    </div>
</header>
