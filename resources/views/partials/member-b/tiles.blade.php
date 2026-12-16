{{-- Shortcut buttons on the member home, three icons: Report (a problem with the site), Invite (the member's join link page) and
     Swap duty (My schedule, where each duty asks for cover). Borrow gear, Rota and Team are in the menu ("Me" page, My schedule).
     Look: .mh-tiles in resources/css/member-home.css. --}}
@php
    $tiles = [
        ['url' => route('problem-report.create', ['from' => request()->getRequestUri()]), 'label' => __('terms.home.tile_report'), 'icon' => 'alert-circle', 'key' => 'report'],
        ['url' => route('member.page', 'invite'), 'label' => __('terms.home.tile_invite'), 'icon' => 'user-plus', 'key' => 'invite'],
        ['url' => route('member.page', 'duties').'#duties-heading', 'label' => __('terms.home.tile_swap'), 'icon' => 'arrows-exchange', 'key' => 'swap'],
    ];
@endphp
<nav data-enter data-tour="tiles" aria-label="{{ __('terms.home.tiles') }}" class="mh-tiles">
    @foreach ($tiles as $tile)
        <a href="{{ $tile['url'] }}" data-tile="{{ $tile['key'] }}" class="mh-tile">
            <x-tabler-icon :name="$tile['icon']" />
            <span>{{ $tile['label'] }}</span>
        </a>
    @endforeach
</nav>
