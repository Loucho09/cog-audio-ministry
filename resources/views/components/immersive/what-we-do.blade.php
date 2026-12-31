{{-- What we do: five rings around one core (scene shape 4). Five lines, one per role, join into one line that ends at the
     Join button (brain/Features/what-we-do-lines.md). A role opens the apply form with that role picked (the form listens
     for "join:open"); without JavaScript the links go to /join. --}}
@props(['n' => '03'])

@php
    // Title, short line, App\Enums\JoinRole value (the form has one "sound" role for Front of House and Monitors).
    $roles = [
        ['Stage', 'Sets everything up', 'stage'],
        ['Front of House', 'Mixes for the church', 'sound'],
        ['Monitors', 'Mixes for the singers', 'sound'],
        ['Livestream', 'Brings it home', 'livestream'],
        ['Recording', 'Keeps every message', 'recording'],
    ];
    // Middle of each row, in percent of the list height.
    $rows = [10, 30, 50, 70, 90];
@endphp

<x-immersive.chapter id="what-we-do" name="What we do" shape="4" labelledby="what-we-do-title">
    <span class="imm-k imm-mono">{{ $n }} &middot; What we do</span>
    <h2 id="what-we-do-title">Five roles. <span class="imm-blue">One sound.</span></h2>
    <div class="imm-mix" x-data>
        <ul class="imm-roles">
            @foreach ($roles as [$title, $text, $role])
                <li>
                    <a href="{{ route('join.create', ['role' => $role]) }}" data-role="{{ $role }}" @click.prevent="$dispatch('join:open', { role: $el.dataset.role })" aria-haspopup="dialog">
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
        {{-- Wide screens: the lines run across to the button. Tablet and phone: they run down to it. --}}
        <svg class="imm-mix-across" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
            @foreach ($rows as $y)
                <path d="M0 {{ $y }}H15C55 {{ $y }} 50 50 88 50" />
            @endforeach
            <path class="imm-mix-one" d="M88 50H100" />
        </svg>
        <svg class="imm-mix-down" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
            @foreach ($rows as $y)
                <path d="M0 {{ $y }}H20Q70 {{ $y }} 70 {{ $y + 9 }}V100" />
            @endforeach
            <path class="imm-mix-one" d="M70 91V100" />
        </svg>
        <a href="{{ route('join.create') }}" class="imm-cta" @click.prevent="$dispatch('join:open', {})" aria-haspopup="dialog">Join the team <span aria-hidden="true">&rarr;</span></a>
    </div>
</x-immersive.chapter>
