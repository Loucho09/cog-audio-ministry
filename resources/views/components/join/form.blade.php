@props([
    // true: bottom sheet below 1024px, inline card from 1024px (homepage). false: always an inline card (/join page).
    'sheet' => true,
])

@aware(['branches' => null])

@php
    // Must be rendered inside <x-join.scope> (Alpine component joinForm, resources/js/join-form.js).
    // text-base (16px) on every field: smaller inputs make iOS zoom the page on focus.
    $input = 'mt-1.5 block w-full min-h-12 rounded-console border border-control bg-surface px-3.5 py-2.5 text-base text-text placeholder:text-muted/60 focus:border-primary focus:outline-none focus:ring-2 focus:ring-signal aria-[invalid=true]:border-live';
    $label = 'block text-sm font-semibold text-text';
    $errorClass = 'mt-1.5 text-sm font-medium text-live';
    $card = 'group-has-[:checked]/opt:border-primary-dark group-has-[:checked]/opt:bg-primary/10 group-has-[:checked]/opt:text-text group-has-[:focus-visible]/opt:ring-2 group-has-[:focus-visible]/opt:ring-signal flex min-h-12 w-full items-center gap-3 rounded-console border border-control bg-surface px-3.5 py-2.5 text-base text-body transition-colors hover:border-primary/60';
    $dot = 'flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-control group-has-[:checked]/opt:border-primary-dark group-has-[:checked]/opt:before:block before:hidden before:h-2 before:w-2 before:rounded-full before:bg-primary-dark';
    // Homepage: an h3 under the section's h2. /join page: an h2 under the page h1.
    $titleLevel = $sheet ? 3 : 2;
    $stepTitles = [1 => 'About you', 2 => 'Where you will serve', 3 => 'A little more'];
@endphp

@if ($sheet)
{{-- Host: below 1024px join-form.js moves it to the end of <body> (out of the content-visibility section, see
     resources/js/join-form.js), from 1024px it stays here and the panel is the inline card. --}}
<div x-ref="host">
    {{-- Backdrop: whole screen, above the header (z-modal). Phones and tablets only, only while open. --}}
    <div x-show="isSheet && open" x-cloak x-transition.opacity.duration.200ms @click="close()" @touchmove.prevent aria-hidden="true" data-join-backdrop class="join-backdrop fixed inset-0 z-modal bg-slate-900/40 dark:bg-slate-950/70 lg:hidden"></div>
@endif

<div
    x-ref="panel"
    id="join-form"
    @if ($sheet)
        :role="isSheet ? 'dialog' : null"
        :aria-modal="isSheet ? 'true' : null"
        :tabindex="isSheet ? '-1' : null"
        :inert="hidden"
        :aria-hidden="hidden ? 'true' : null"
        @keydown.tab="trapFocus($event)"
        @touchstart="dragStart($event)"
        @touchmove="dragMove($event)"
        @touchend="dragEnd()"
        @touchcancel="dragEnd()"
        :data-open="open ? 'true' : 'false'"
        data-lenis-prevent
        class="join-panel border-border bg-white focus:outline-none dark:bg-section lg:rounded-console lg:border lg:bg-surface lg:dark:bg-surface"
    @else
        class="rounded-console border border-border bg-surface"
    @endif
    aria-labelledby="join-form-title"
>
    @if ($sheet)
        {{-- Drag handle (phone sheet): swipe down more than 80px to close. --}}
        <div data-drag-handle aria-hidden="true" class="flex justify-center pt-2.5 md:hidden lg:hidden">
            <span class="h-1 w-10 rounded-full bg-border"></span>
        </div>
    @endif
    <div class="{{ $sheet ? 'join-panel-body ' : '' }}p-5 sm:p-6 lg:p-8">
        {{-- Header: step readout, progress, and the close button (phone sheet only). --}}
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="t-label text-muted" aria-live="polite"><span x-show="!done">Step <span x-text="step"></span> of 3</span><span x-show="done" x-cloak>Application sent</span></p>
                <h{{ $titleLevel }} id="join-form-title" class="mt-2 text-2xl font-semibold tracking-tight text-text" x-text="done ? 'Thank you!' : ({{ \Illuminate\Support\Js::from($stepTitles) }})[step]">{{ $stepTitles[1] }}</h{{ $titleLevel }}>
            </div>
            @if ($sheet)
                <button type="button" data-close @click="close()" x-show="isSheet" x-cloak class="-mr-2 -mt-1 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-console text-body hover:bg-text/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-signal" aria-label="Close the application form">
                    <x-tabler-icon name="x" class="h-5 w-5" />
                </button>
            @endif
        </div>

        <div x-show="!done" class="mt-4 flex gap-1.5" aria-hidden="true">
            @foreach ([1, 2, 3] as $n)
                <span class="h-1 flex-1 rounded-full transition-colors duration-300" :class="step >= {{ $n }} ? 'bg-primary-dark dark:bg-primary' : 'bg-border'"></span>
            @endforeach
        </div>

        <form x-ref="form" x-show="!done" method="POST" action="{{ route('join.store') }}" @submit.prevent="submit()" novalidate class="mt-6">
            @csrf
            <noscript><style>[x-cloak] { display: block !important; }</style></noscript>

            {{-- Honeypot: hidden from people and screen readers; bots tend to fill it. --}}
            <div class="hidden" aria-hidden="true">
                <label for="join-website">Leave this field empty</label>
                <input type="text" id="join-website" name="website" x-model="data.website" tabindex="-1" autocomplete="off">
            </div>

            {{-- STEP 1 --}}
            <div data-step="1" x-show="step === 1" x-cloak class="space-y-5">
                <div>
                    <label for="join-full_name" class="{{ $label }}">Full name</label>
                    <input type="text" id="join-full_name" name="full_name" x-model="data.full_name" value="{{ old('full_name') }}" maxlength="120" autocomplete="name" required class="{{ $input }}" :aria-invalid="error('full_name') ? 'true' : 'false'" :aria-describedby="error('full_name') ? 'join-err-full_name' : null">
                    <p id="join-err-full_name" x-show="error('full_name')" x-text="error('full_name')" class="{{ $errorClass }}"></p>
                </div>
                <div>
                    <label for="join-contact_number" class="{{ $label }}">Mobile number</label>
                    <input type="tel" inputmode="tel" id="join-contact_number" name="contact_number" x-model="data.contact_number" value="{{ old('contact_number') }}" maxlength="30" autocomplete="tel" required placeholder="e.g. 0917 123 4567" class="{{ $input }}" :aria-invalid="error('contact_number') ? 'true' : 'false'" :aria-describedby="error('contact_number') ? 'join-err-contact_number' : null">
                    <p id="join-err-contact_number" x-show="error('contact_number')" x-text="error('contact_number')" class="{{ $errorClass }}"></p>
                </div>
                <div>
                    <label for="join-email" class="{{ $label }}">Email</label>
                    <input type="email" id="join-email" name="email" x-model="data.email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required class="{{ $input }}" :aria-invalid="error('email') ? 'true' : 'false'" :aria-describedby="error('email') ? 'join-err-email' : null">
                    <p id="join-err-email" x-show="error('email')" x-text="error('email')" class="{{ $errorClass }}"></p>
                </div>
            </div>

            {{-- STEP 2 --}}
            <div data-step="2" x-show="step === 2" x-cloak class="space-y-6">
                <fieldset>
                    <legend class="{{ $label }}">Where would you like to serve?</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach (\App\Enums\JoinRole::cases() as $role)
                            <label class="group/opt relative block {{ $loop->last && $loop->count % 2 === 1 ? 'sm:col-span-2' : '' }}">
                                <input type="radio" name="role" value="{{ $role->value }}" x-model="data.role" @checked(old('role', request('role')) === $role->value) class="peer sr-only" :aria-describedby="error('role') ? 'join-err-role' : null">
                                <span class="{{ $card }}"><span aria-hidden="true" class="{{ $dot }}"></span>{{ $role->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p id="join-err-role" x-show="error('role')" x-text="error('role')" class="{{ $errorClass }}"></p>
                </fieldset>
                <div>
                    <label for="join-branch_id" class="{{ $label }}">Your church</label>
                    <select id="join-branch_id" name="branch_id" x-model="data.branch_id" required class="{{ $input }}" :aria-invalid="error('branch_id') ? 'true' : 'false'" :aria-describedby="error('branch_id') ? 'join-err-branch_id' : null">
                        <option value="">Choose your church</option>
                        @foreach ($branches ?? \App\Support\JoinFormOptions::branches() as $branch)
                            <option value="{{ $branch['id'] }}" @selected((string) old('branch_id') === (string) $branch['id'])>{{ $branch['label'] }}</option>
                        @endforeach
                    </select>
                    <p id="join-err-branch_id" x-show="error('branch_id')" x-text="error('branch_id')" class="{{ $errorClass }}"></p>
                </div>
            </div>

            {{-- STEP 3 --}}
            <div data-step="3" x-show="step === 3" x-cloak class="space-y-6">
                <fieldset>
                    <legend class="{{ $label }}">Your experience</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-3">
                        @foreach (\App\Enums\JoinExperience::cases() as $level)
                            <label class="group/opt relative block">
                                <input type="radio" name="experience" value="{{ $level->value }}" x-model="data.experience" @checked(old('experience') === $level->value) class="peer sr-only" :aria-describedby="error('experience') ? 'join-err-experience' : null">
                                <span class="{{ $card }}"><span aria-hidden="true" class="{{ $dot }}"></span>{{ $level->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p id="join-err-experience" x-show="error('experience')" x-text="error('experience')" class="{{ $errorClass }}"></p>
                </fieldset>

                <fieldset x-show="visibleServices.length > 0">
                    <legend class="{{ $label }}">Which services can you serve at? <span class="font-normal text-muted">(optional)</span></legend>
                    <div class="mt-2 grid gap-2">
                        <template x-for="service in visibleServices" :key="service.id">
                            <label class="group/opt relative block">
                                <input type="checkbox" name="available_services[]" :value="service.id" x-model="data.available_services" class="peer sr-only">
                                <span class="{{ $card }}"><span aria-hidden="true" class="flex h-4 w-4 shrink-0 items-center justify-center rounded-sm border border-control group-has-[:checked]/opt:border-primary-dark group-has-[:checked]/opt:bg-primary-dark"><x-tabler-icon name="check" class="hidden h-3 w-3 text-white group-has-[:checked]/opt:block" /></span><span x-text="service.label"></span></span>
                            </label>
                        </template>
                    </div>
                </fieldset>

                <div>
                    <label for="join-message" class="{{ $label }}">Anything you would like us to know? <span class="font-normal text-muted">(optional)</span></label>
                    <textarea id="join-message" name="message" x-model="data.message" rows="3" maxlength="1000" class="{{ $input }}" :aria-invalid="error('message') ? 'true' : 'false'">{{ old('message') }}</textarea>
                    <p x-show="error('message')" x-text="error('message')" class="{{ $errorClass }}"></p>
                </div>

                <div>
                    <label for="join-consent" class="flex min-h-11 cursor-pointer items-start gap-3 text-base text-body">
                        <input type="checkbox" id="join-consent" name="consent" value="1" x-model="data.consent" @checked(old('consent')) class="mt-0.5 size-5 shrink-0 rounded-sm border-control text-primary-dark focus:ring-2 focus:ring-signal" :aria-invalid="error('consent') ? 'true' : 'false'" :aria-describedby="error('consent') ? 'join-err-consent' : null">
                        <span>I agree that the ministry may contact me about my application using these details.</span>
                    </label>
                    <p id="join-err-consent" x-show="error('consent')" x-text="error('consent')" class="{{ $errorClass }}"></p>
                </div>
            </div>

            <p x-show="formError" x-cloak x-text="formError" role="alert" class="mt-5 rounded-console border border-live/40 bg-live-tint/50 px-3.5 py-2.5 text-sm font-medium text-live dark:bg-live-tint/30"></p>

            {{-- Actions: a sticky footer inside the modal (always visible above the fields), full width on phones. --}}
            <div class="{{ $sheet ? 'join-panel-footer bg-white dark:bg-section lg:bg-transparent lg:dark:bg-transparent ' : '' }}mt-7 flex flex-wrap items-center gap-3">
                <button type="button" x-show="step > 1" x-cloak @click="back()" class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 rounded-console border border-control px-5 sm:flex-none font-mono text-sm font-medium uppercase tracking-[0.12em] text-text hover:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-signal">&larr; Back</button>
                <button type="submit" :disabled="submitting" :aria-busy="submitting ? 'true' : null" class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 rounded-console bg-button px-6 font-mono text-sm font-medium uppercase tracking-[0.12em] text-white transition-colors hover:brightness-110 focus:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-70 sm:flex-none">
                    <span x-show="step < 3">Continue &rarr;</span>
                    <span x-show="step === 3 && !submitting" x-cloak>Send application</span>
                    <span x-show="step === 3 && submitting" x-cloak>Sending&hellip;</span>
                </button>
            </div>
        </form>

        {{-- Success --}}
        <div x-show="done" x-cloak x-ref="success" tabindex="-1" class="mt-6 focus:outline-none" role="status">
            <p class="text-lg font-semibold text-text" x-text="message"></p>
            <p class="mt-2 text-base text-body">Here is what happens next.</p>
            <x-join.path compact class="mt-5" />
            @if ($sheet)
                <button type="button" @click="close()" x-show="isSheet" class="mt-6 inline-flex min-h-12 w-full items-center justify-center rounded-console bg-button px-6 font-mono text-sm font-medium uppercase tracking-[0.12em] text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-signal">Close</button>
            @endif
        </div>
    </div>
</div>
@if ($sheet)
</div>
@endif
