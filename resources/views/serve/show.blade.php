{{-- Public "Ways to serve" page: one card per role from components/join/role-meta.php, each with Apply (opens /join with the role picked)
     and Share (phone share sheet, or copies the link). Copy stays general on purpose: no church facts that the owner has not given. --}}
@php
    $roles = require resource_path('views/components/join/role-meta.php');
@endphp
<x-public-layout
    title="Ways to serve"
    description="Join the COG Audio Ministry. No experience needed. See the ways you can serve and share them with a friend."
    :transparent-nav="false"
>
    <section class="mx-auto w-full max-w-5xl px-4 pb-20 pt-32 sm:px-6">
        <h1 class="text-3xl font-extrabold tracking-tight text-text sm:text-4xl">Ways to serve</h1>
        <p class="mt-4 max-w-2xl text-base text-body">
            <strong class="font-semibold text-text">No experience needed.</strong>
            Pick what interests you and we will teach you the rest. Know someone who would love this? Share their card with them.
        </p>

        <ul class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach ($roles as $key => $role)
                @php($applyUrl = route('join.create', ['role' => $key]))
                <li id="role-{{ $key }}" class="flex flex-col rounded-2xl border border-border bg-surface p-6 shadow-sm" data-serve-role="{{ $key }}">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-primary/10 text-primary-dark dark:text-primary">
                        <x-tabler-icon :name="$role['icon']" class="h-6 w-6" />
                    </span>
                    <h2 class="mt-4 text-lg font-bold text-text">{{ $role['title'] }}</h2>
                    <p class="mt-1 text-sm text-body">{{ $role['line'] }}</p>
                    <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-primary-dark dark:text-primary">No experience needed</p>
                    <div class="mt-auto flex flex-wrap gap-2 pt-5"
                         x-data="{ copied: false, async share() {
                             const data = { title: @js($role['title'].' · COG Audio Ministry'), url: @js($applyUrl) };
                             if (navigator.share) { try { await navigator.share(data); return; } catch (e) { if (e && e.name === 'AbortError') return; } }
                             try { await navigator.clipboard.writeText(data.url); this.copied = true; setTimeout(() => this.copied = false, 2000); } catch (e) {}
                         } }">
                        <x-site.button :href="$applyUrl">Apply</x-site.button>
                        <x-site.button variant="secondary" type="button" x-on:click="share()">
                            <span x-show="! copied">Share</span>
                            <span x-show="copied" x-cloak>Link copied</span>
                        </x-site.button>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
</x-public-layout>
