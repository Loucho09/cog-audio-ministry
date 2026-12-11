{{-- Team: a circle of people (scene shape 9). Shows only when someone is featured and published
     (App\Support\HomepageTeam); members arrive full-time first. --}}
@props(['n' => '08', 'members' => collect()])

@php
    $members = collect($members);
    $initials = fn (string $name) => \Illuminate\Support\Str::of($name)->explode(' ')->filter()->take(2)
        ->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))->implode('');
@endphp

@if ($members->isNotEmpty())
    <x-immersive.chapter id="team" name="Team" shape="9" align="right" labelledby="team-title">
        <span class="imm-k imm-mono">{{ $n }} &middot; The team</span>
        <h2 id="team-title">Meet the team.</h2>
        <ul class="imm-team">
            @foreach ($members as $member)
                <li>
                    <div class="imm-ph imm-mono">
                        @if ($member->photo_url)
                            <img src="{{ $member->photo_url }}" alt="{{ $member->name }}" width="400" height="400" loading="lazy" decoding="async">
                        @else
                            <span aria-hidden="true">{{ $initials($member->name) }}</span>
                        @endif
                    </div>
                    <h3>{{ $member->name }}</h3>
                    @if ($member->role_title)
                        <p>{{ $member->role_title }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-immersive.chapter>
@endif
