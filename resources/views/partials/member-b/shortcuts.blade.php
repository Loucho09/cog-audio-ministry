{{-- "More" on the "Me" page (route member.page, me): every other place a member may go, in three groups of rows (icon, name, one line on
     what it is, arrow). Same links as before; only the look changed. --}}
@php
    $me = auth()->user();
    $photo = \App\Support\ProfilePhoto::url($me);
    $groups = [
        'duties' => [
            ['url' => route('member.page', 'duties'), 'label' => __('terms.todo.shortcut_schedule'), 'hint' => 'schedule', 'icon' => 'calendar'],
            $me->can('create', \App\Models\MemberUnavailability::class)
                ? ['url' => route('member.page', 'days-off'), 'label' => __('terms.home.days_off'), 'hint' => 'days_off', 'icon' => 'calendar-x'] : null,
            ['url' => route('equipment.scanner'), 'label' => __('terms.todo.shortcut_gear'), 'hint' => 'gear', 'icon' => 'qrcode'],
        ],
        'team' => [
            ['url' => route('member.page', 'training'), 'label' => __('terms.home.my_training'), 'hint' => 'training', 'icon' => 'school'],
            $me->can('create', \App\Models\LessonProgress::class)
                ? ['url' => route('training.simulator'), 'label' => __('member_pages.simulator_link'), 'hint' => 'simulator', 'icon' => 'adjustments-horizontal'] : null,
            ['url' => route('member.page', 'announcements'), 'label' => __('member_pages.announcements_link'), 'hint' => 'announcements', 'icon' => 'speakerphone'],
            ['url' => route('member.page', 'invite'), 'label' => __('member_pages.invite_link'), 'hint' => 'invite', 'icon' => 'user-plus'],
            ['url' => route('member.page', 'branch'), 'label' => __('member_pages.branch_link'), 'hint' => 'branch', 'icon' => 'building-church'],
        ],
        'account' => [
            ['url' => route('profile.edit'), 'label' => __('Edit profile'), 'hint' => 'profile', 'icon' => 'user', 'photo' => true],
            ['url' => route('settings.edit'), 'label' => __('member_pages.settings_link'), 'hint' => 'settings', 'icon' => 'settings'],
            ['url' => route('password.change'), 'label' => __('Change password'), 'hint' => 'password', 'icon' => 'lock'],
        ],
    ];
@endphp
<nav data-reveal aria-labelledby="more-heading" class="ov-card mh-more">
    <h2 id="more-heading" class="sr-only">{{ __('terms.home.more') }}</h2>
    @foreach ($groups as $group => $rows)
        <section class="mh-group" aria-labelledby="more-{{ $group }}">
            <h3 id="more-{{ $group }}" class="mh-group-title">{{ __('member_pages.groups.'.$group) }}</h3>
            <ul class="mh-rows">
                @foreach (array_filter($rows) as $row)
                    <li>
                        <a href="{{ $row['url'] }}" data-more-link="{{ $row['hint'] }}" class="mh-row">
                            <span @class(['mh-row-icon', 'mh-row-photo' => ($row['photo'] ?? false) && $photo]) aria-hidden="true">
                                @if (($row['photo'] ?? false) && $photo)
                                    <img src="{{ $photo }}" alt="" width="40" height="40" loading="lazy">
                                @else
                                    <x-tabler-icon :name="$row['icon']" />
                                @endif
                            </span>
                            <span class="mh-row-text">
                                <b>{{ $row['label'] }}</b>
                                <small>{{ __('member_pages.hints.'.$row['hint']) }}</small>
                            </span>
                            <x-tabler-icon name="chevron-right" class="mh-row-go" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</nav>
