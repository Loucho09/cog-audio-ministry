{{-- CH 06. Join: the path to serving (left), and the 3-step application form (right on desktop, a bottom sheet on phones).
     One shared form (components/join/*, resources/js/join-form.js) also powers the /join page.
     Opens from the Apply button, the role chips, the hero's "join:open" event, and links like /#join?role=sound.
     No data-reveal / transform on ancestors of the form: the phone sheet is position: fixed. --}}
@props(['churches' => null, 'schedule' => null])

@php
    $branchOptions = $churches ? \App\Support\JoinFormOptions::branches($churches) : null;
    $serviceOptions = $schedule ? \App\Support\JoinFormOptions::services($schedule['weekly'], optional($churches?->first(fn ($b) => $b->is_main))->id) : null;
    $roleChips = \App\Enums\JoinRole::cases();
@endphp

<x-section id="join" tone="surface">
    <x-join.scope :sheet="true" :listen="true" :branches="$branchOptions" :services="$serviceOptions" class="grid gap-12 lg:grid-cols-12 lg:gap-8">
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
                <x-button :href="route('join.create')" @click.prevent="openForm(null, $el)" aria-controls="join-form">Apply to join &rarr;</x-button>
            </div>

            <div class="mt-8">
                <p class="t-label text-muted" id="join-roles-label">Pick where you want to start</p>
                <ul class="mt-3 flex flex-wrap gap-2" aria-labelledby="join-roles-label">
                    @foreach ($roleChips as $role)
                        <li>
                            <a
                                href="{{ route('join.create', ['role' => $role->value]) }}"
                                @click.prevent="openForm('{{ $role->value }}', $el)"
                                class="inline-flex min-h-11 items-center rounded-console border border-control bg-surface px-3.5 text-sm font-medium text-body transition-colors hover:border-primary hover:text-text focus:outline-none focus-visible:ring-2 focus-visible:ring-signal"
                                :class="data.role === '{{ $role->value }}' ? '!border-primary-dark bg-primary/10 text-text' : ''"
                            >{{ $role->label() }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <x-join.path class="mt-12" />
        </div>

        <div class="lg:col-span-7 lg:pl-4">
            <x-join.form :sheet="true" />
        </div>
    </x-join.scope>
</x-section>
