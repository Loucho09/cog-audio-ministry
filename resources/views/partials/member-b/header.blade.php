{{-- Member home header, same parts and look as the admin pages (resources/css/admin-head.css): [duties to answer | today, h1, greeting].
     The line under the title says the count in words, so the big number is for the eyes only. $greeting comes from DashboardController. --}}
@php
    $fullName = trim(auth()->user()->name);
    $firstName = \Illuminate\Support\Str::before($fullName, ' ') ?: $fullName;
    $firstName = rtrim($firstName, '.'); // "Prof." ends the greeting sentence with one dot
    $today = now()->timezone(config('app.timezone'));
    $rest = match (true) {
        $home->replyCount > 0 => trans_choice('terms.home.reply_count', $home->replyCount, ['count' => $home->replyCount]),
        $home->current !== null => $home->current['hint'],
        default => __('terms.todo.all_set_hint'),
    };
@endphp
<header data-enter class="cog-head">
    <div class="cog-head-main">
        <x-admin-number :value="$home->replyCount" />
        <p class="cog-page-kicker mh-caps"><time datetime="{{ $today->toDateString() }}">{{ $today->format('l, F j') }}</time></p>
        <h1 class="cog-head-title">{{ $home->title }}</h1>
        <p class="cog-head-sub">{{ __('terms.home.sub', ['greeting' => __($greeting), 'name' => $firstName, 'rest' => $rest]) }}</p>
    </div>
</header>
