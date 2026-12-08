{{-- What we do: five rings around one core (scene shape 4). Generic role descriptions only. --}}
@props(['n' => '03'])

@php
    $roles = [
        ['Front of House', 'Mixes the sound the congregation hears, so every word and song comes through clearly.'],
        ['Monitors', 'Mixes what singers and musicians hear on stage.'],
        ['Broadcast / Livestream', 'Shares the service with those at home.'],
        ['Recording', 'Captures messages and songs to keep and share later.'],
        ['Stage & Patching', 'Mics, cables and instruments, ready before each service.'],
    ];
@endphp

<x-immersive.chapter id="what-we-do" name="What we do" shape="4" labelledby="what-we-do-title">
    <span class="imm-k imm-mono">{{ $n }} &middot; What we do</span>
    <h2 id="what-we-do-title">Five roles. One sound.</h2>
    <ul class="imm-roles">
        @foreach ($roles as [$title, $text])
            <li>
                <span class="imm-mono" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <div>
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                </div>
            </li>
        @endforeach
    </ul>
</x-immersive.chapter>
