{{-- Shortcut tiles on the member home: Swap duty (My schedule, where each duty asks for cover), Borrow gear (the gear scanner),
     Rota (the services of every branch on My schedule) and Team (My branch). Look: .mh-tiles in resources/css/member-home.css. --}}
@php
    $tiles = [
        ['url' => route('member.page', 'duties').'#duties-heading', 'label' => __('terms.home.tile_swap'), 'icon' => 'arrows-exchange', 'key' => 'swap'],
        ['url' => route('equipment.scanner'), 'label' => __('terms.home.tile_gear'), 'icon' => 'microphone', 'key' => 'gear'],
        ['url' => route('member.page', 'duties').'#services-heading', 'label' => __('terms.home.tile_rota'), 'icon' => 'calendar', 'key' => 'rota'],
        ['url' => route('member.page', 'branch'), 'label' => __('terms.home.tile_team'), 'icon' => 'users', 'key' => 'team'],
    ];
@endphp
<nav data-enter aria-label="{{ __('terms.home.tiles') }}" class="mh-tiles">
    @foreach ($tiles as $tile)
        <a href="{{ $tile['url'] }}" data-tile="{{ $tile['key'] }}" class="mh-tile">
            <x-tabler-icon :name="$tile['icon']" />
            <span>{{ $tile['label'] }}</span>
        </a>
    @endforeach
</nav>
