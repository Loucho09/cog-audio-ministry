{{-- Public "Ways to serve" page: one numbered row per role from components/join/role-meta.php, each with Apply (opens /join with the role picked)
     and Share (phone share sheet, or copies the link). Copy stays general on purpose: no church facts that the owner has not given. --}}
@php
    $roles = require resource_path('views/components/join/role-meta.php');
@endphp
<x-public-layout
    title="Ways to serve"
    description="Join the COG Audio Ministry. See the ways you can serve and share them with a friend."
    :transparent-nav="false"
>
    <div class="imm imm-page">
        <x-immersive.page-head
            :kicker="config('ministry.name')"
            title="Ways to serve"
            lead="No experience needed. Pick what interests you and we will teach you the rest. Know someone who would love this? Share their card with them."
        />

        <ol class="imm-serve" role="list">
            @foreach ($roles as $key => $role)
                @php($applyUrl = route('join.create', ['role' => $key]))
                <li id="role-{{ $key }}" data-serve-role="{{ $key }}" data-imm-enter>
                    <span class="imm-mono" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                    <div>
                        <h2 id="title-{{ $key }}">{{ $role['title'] }}</h2>
                        <p>{{ $role['line'] }}</p>
                    </div>
                    <div class="imm-serve-actions"
                         x-data="{ copied: false, async share() {
                             const data = { title: @js($role['title'].' · COG Audio Ministry'), url: @js($applyUrl) };
                             if (navigator.share) { try { await navigator.share(data); return; } catch (e) { if (e && e.name === 'AbortError') return; } }
                             try { await navigator.clipboard.writeText(data.url); this.copied = true; setTimeout(() => this.copied = false, 2000); } catch (e) {}
                         } }">
                        <a class="imm-btn imm-solid" id="apply-{{ $key }}" aria-labelledby="apply-{{ $key }} title-{{ $key }}" href="{{ $applyUrl }}">Apply</a>
                        <button class="imm-btn" id="share-{{ $key }}" aria-labelledby="share-{{ $key }} title-{{ $key }}" type="button" x-on:click="share()">
                            <span x-show="! copied">Share</span>
                            <span x-show="copied" x-cloak>Link copied</span>
                        </button>
                        <span class="sr-only" role="status" x-text="copied ? 'Link copied' : ''"></span>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</x-public-layout>
