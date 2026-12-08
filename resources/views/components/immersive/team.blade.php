{{-- Team: a circle of people (scene shape 9). Behind the show_team flag (config/ministry.php), default OFF.
     Featured members arrive full-time first from the controller; with nobody featured, four labelled placeholders show. --}}
@props(['n' => '08', 'members' => collect()])

@php
    $members = collect($members);
    $initials = fn (string $name) => \Illuminate\Support\Str::of($name)->explode(' ')->filter()->take(2)
        ->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))->implode('');
@endphp

@if (config('ministry.show_team'))
    <x-immersive.chapter id="team" name="Team" shape="9" align="right" labelledby="team-title">
        <span class="imm-k imm-mono">{{ $n }} &middot; The team</span>
        <h2 id="team-title">Meet the team.</h2>
        <ul class="imm-team">
            @forelse ($members as $member)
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
            @empty
                @foreach (range(1, 4) as $placeholder)
                    {{-- TODO: team member placeholder. Add featured team members in Filament; placeholders disappear automatically. --}}
                    <li class="imm-placeholder">
                        <div class="imm-ph imm-mono">Photo pending</div>
                        <h3>TODO: team member</h3>
                        <p>Role to be added</p>
                    </li>
                @endforeach
            @endforelse
        </ul>
    </x-immersive.chapter>
@endif
