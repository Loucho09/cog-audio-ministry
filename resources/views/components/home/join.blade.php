{{-- CH 06. Join: the intro, Apply button and role chips (left); the path to serving (right on desktop).
     The apply form is a modal: teleported to <body> by components/join/form (bottom sheet below 640px, centred dialog above),
     so it never sits inside this section. One shared form (components/join/*, resources/js/join-form.js) also powers /join.
     Opens from the Apply button, the role chips, the hero's "join:open" event, and links like /#join?role=sound.
     Set up lazily (resources/js/alpine-lazy.js) so the first load stays light; at once when the page came back with errors. --}}
@props(['churches' => null, 'schedule' => null])

@php
    $branchOptions = $churches ? \App\Support\JoinFormOptions::branches($churches) : null;
    $serviceOptions = $schedule ? \App\Support\JoinFormOptions::services($schedule['weekly'], optional($churches?->first(fn ($b) => $b->is_main))->id) : null;
    $roleMeta = require resource_path('views/components/join/role-meta.php');
@endphp

<x-section id="join" tone="surface">
    <x-join.scope :sheet="true" :listen="true" :branches="$branchOptions" :services="$serviceOptions" :x-ignore="! $errors->any()" :data-alpine-lazy="$errors->any() ? null : 'join:open'" :data-alpine-lazy-hash="$errors->any() ? null : '#join'" :data-alpine-lazy-param="$errors->any() ? null : 'role'" class="grid gap-12 lg:grid-cols-12 lg:gap-8">
        <div class="lg:col-span-5">
            <div data-fx="fader-heading">
                <x-section-heading
                    id="join"
                    channel="06"
                    eyebrow="Join"
                    title="Serve with us."
                    description="Do you love serving through sound, stage, or livestream? You do not need to be an expert. We will gladly teach and walk with you. Halina at sumama sa amin!"
                />
            </div>

            <div class="mt-8">
                <x-button :href="route('join.create')" @click.prevent="openForm(null, $el)" aria-controls="join-form" aria-haspopup="dialog">Apply to join &rarr;</x-button>
            </div>

            <div class="mt-8">
                <p class="t-label text-muted" id="join-roles-label">Pick where you want to start</p>
                <ul class="mt-3 flex flex-wrap gap-2" aria-labelledby="join-roles-label">
                    @foreach ($roleMeta as $value => $meta)
                        <li>
                            {{-- Every chip opens the form with that role already selected. --}}
                            <button
                                type="button"
                                @click="openForm('{{ $value }}', $el)"
                                aria-controls="join-form"
                                aria-haspopup="dialog"
                                data-role-chip="{{ $value }}"
                                class="inline-flex min-h-11 items-center rounded-console border border-control bg-surface px-3.5 text-sm font-medium text-body transition-colors hover:border-primary hover:text-text focus:outline-none focus-visible:ring-2 focus-visible:ring-signal"
                            >{{ $meta['title'] }}</button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="lg:col-span-7 lg:pl-4">
            <x-join.path class="mt-12 lg:mt-0" />
        </div>

        <x-join.form :sheet="true" />
    </x-join.scope>
</x-section>
