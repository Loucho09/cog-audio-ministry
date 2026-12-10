{{-- Overview header (/admin and the admin /dashboard), same parts and look as every panel page header (resources/css/admin-head.css):
     [To do count | branch, h1, greeting | Add event, New announcement]. The h1 says the count in words, so the big number is for the eyes only.
     Uses $inbox, $weekRange, $greeting, $links, $where. --}}
@php
    $todoCount = $inbox->count();
    // The dates stay together on one line: no-break spaces, and a word joiner because a line may also break after the dash.
    $range = str_replace([' ', '–'], [html_entity_decode('&nbsp;'), '–'.html_entity_decode('&#8288;')], $weekRange);
@endphp
<header data-enter class="cog-head">
    <div class="cog-head-main">
        <x-admin-number :value="$todoCount" />
        @if ($where !== '')
            <p class="cog-page-kicker" data-page-kicker>{{ mb_strtoupper($where) }}</p>
        @endif
        <h1 class="cog-head-title">{{ $todoCount === 0 ? __('terms.admin_home.all_set') : trans_choice('terms.admin_home.heading', $todoCount, ['count' => $todoCount]) }}</h1>
        <p class="cog-head-sub">{{ __('terms.admin_home.greeting', ['greeting' => __($greeting), 'name' => trim(auth()->user()->name), 'range' => $range]) }}</p>
    </div>

    <div class="cog-head-actions">
        <a href="{{ $links['event'] }}" class="cog-head-btn">{{ __('terms.admin_home.add_event') }}</a>
        <a href="{{ $links['announcement'] }}" class="cog-head-btn cog-head-btn-main">{{ __('terms.admin_home.new_announcement') }}</a>
    </div>
</header>
