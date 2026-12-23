{{-- Join: everything opens around the viewer (scene shape 11). Reuses the working apply form: <x-join.scope> (Alpine
     joinForm, resources/js/join-form.js) and <x-join.form> (a modal teleported to <body>, styled as on the rest of the
     site). Opens from the Apply button, the role chips, and links like /#join?role=sound. No-JS: the button goes to /join. --}}
@props(['n' => '10', 'churches' => null, 'schedule' => null])

@php
    $branchOptions = $churches ? \App\Support\JoinFormOptions::branches($churches) : null;
    $serviceOptions = $schedule ? \App\Support\JoinFormOptions::services($schedule['weekly'], optional($churches?->first(fn ($b) => $b->is_main))->id) : null;
    $roleMeta = require resource_path('views/components/join/role-meta.php');
@endphp

<section id="join" class="imm-ch imm-center" data-chapter data-name="Join" data-shape="11" data-variant="panel" aria-labelledby="join-title">
    <x-join.scope :sheet="true" :listen="true" :branches="$branchOptions" :services="$serviceOptions" :x-ignore="! $errors->any()" :data-alpine-lazy="$errors->any() ? null : 'join:open'" :data-alpine-lazy-hash="$errors->any() ? null : '#join'" :data-alpine-lazy-param="$errors->any() ? null : 'role'" class="imm-card imm-panel">
        <span class="imm-k imm-mono">{{ $n }} &middot; Join</span>
        <div class="imm-cols"><div>
        <h2 id="join-title">Serve with us.</h2>
        <p>No experience needed. If you have a willing heart, we will teach you the rest, one service at a time.</p>

        <p class="imm-mono" id="join-roles-label" style="font-size: 11px; color: var(--im-muted)">Pick where you want to start</p>
        <ul class="imm-pick" aria-labelledby="join-roles-label">
            @foreach ($roleMeta as $value => $meta)
                <li>
                    <button type="button" @click="openForm('{{ $value }}', $el)" aria-controls="join-form" aria-haspopup="dialog" data-role-chip="{{ $value }}">{{ $meta['title'] }}</button>
                </li>
            @endforeach
        </ul>

        <a href="{{ route('join.create') }}" class="imm-cta" @click.prevent="openForm(null, $el)" aria-controls="join-form" aria-haspopup="dialog">Apply to join <span aria-hidden="true">&rarr;</span></a>
        </div>

        <ol class="imm-steps">
            <li><span class="imm-mono">Step 1</span><b>Pick your church and send the form.</b></li>
            <li><span class="imm-mono">Step 2</span><b>Your branch admin reviews it.</b></li>
            <li><span class="imm-mono">Step 3</span><b>Get your account and first duty.</b></li>
        </ol></div>

        <x-join.form :sheet="true" />
    </x-join.scope>
</section>
