{{-- "More": every other place a member may go, as equal buttons. Shown on the "Me" page (route member.page, me). --}}
@php
    $links = [
        route('profile.edit') => __('Edit profile'),
        route('member.page', 'duties') => __('terms.todo.shortcut_schedule'),
        route('member.page', 'days-off') => auth()->user()->can('create', \App\Models\MemberUnavailability::class) ? __('terms.home.days_off') : null,
        route('member.page', 'training') => __('terms.home.my_training'),
        route('member.page', 'announcements') => __('member_pages.announcements_link'),
        route('member.page', 'invite') => __('member_pages.invite_link'),
        route('member.page', 'branch') => __('member_pages.branch_link'),
        route('equipment.scanner') => __('terms.todo.shortcut_gear'),
        route('settings.edit') => __('member_pages.settings_link'),
        route('password.change') => __('Change password'),
    ];
@endphp
<nav data-reveal aria-labelledby="more-heading" class="ov-card">
    <div class="ov-card-head">
        <h2 id="more-heading" class="ov-title">{{ __('terms.home.more') }}</h2>
    </div>
    <ul class="mh-links">
        @foreach (array_filter($links) as $url => $label)
            <li><a href="{{ $url }}" class="ov-btn">{{ $label }}</a></li>
        @endforeach
    </ul>
</nav>
