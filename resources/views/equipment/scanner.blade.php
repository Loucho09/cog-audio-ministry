@php
    $btn = 'inline-flex min-h-12 w-full items-center justify-center rounded-console bg-primary-dark px-6 text-base font-semibold text-surface transition-opacity hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60';
    $btnGhost = 'inline-flex min-h-12 items-center justify-center rounded-console border border-border bg-surface px-5 text-sm font-semibold text-text transition-colors hover:bg-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background';
@endphp

<x-app-layout :title="__('terms.gear.scan_title')">
    <div class="mx-auto max-w-lg">
        <article class="rounded-console border border-border bg-surface">
            <header class="border-b border-border p-5">
                <p class="t-label text-text/70">CH &mdash; Scan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-text">{{ __('terms.gear.scan_title') }}</h1>
                <p class="mt-2 text-sm text-text/70">{{ __('terms.gear.scan_lead') }}</p>
            </header>

            {{-- Camera scanner (resources/js/equipment-scanner.js). Hidden without JavaScript; the code form below always works. --}}
            <section x-data="equipmentScanner({ origin: @js(config('app.url')) })" x-cloak aria-label="Camera scanner" class="border-b border-border p-5">
                <div class="relative aspect-square w-full overflow-hidden rounded-console bg-console">
                    <video x-ref="video" class="h-full w-full object-cover" muted playsinline aria-hidden="true"></video>

                    {{-- Viewfinder: matches the library's centred two-thirds scan region. --}}
                    <div class="pointer-events-none absolute inset-[16.67%] rounded-console border-2 border-white/80" aria-hidden="true"></div>

                    <div x-show="state !== 'scanning' && state !== 'found'" class="absolute inset-0 flex bg-console items-center justify-center p-6 text-center">
                        <p class="t-label text-white/70" aria-hidden="true">No signal</p>
                    </div>
                </div>

                <p class="mt-3 flex items-start gap-2 font-mono text-sm text-text/80">
                    <span class="mt-1.5 inline-block h-2 w-2 shrink-0 rounded-full" :class="state === 'scanning' ? 'bg-signal' : 'bg-text/30'" aria-hidden="true"></span>
                    <span x-text="hint || status"></span>
                </p>

                <div class="mt-4 flex flex-wrap gap-3">
                    <button type="button" x-ref="startBtn" x-show="canStart" @click="start(); $nextTick(() => $refs.stopBtn.offsetParent && $refs.stopBtn.focus())" class="{{ $btn }} sm:w-auto">{{ __('terms.gear.start_camera') }}</button>
                    <button type="button" x-ref="stopBtn" x-show="state === 'scanning' || state === 'starting'" @click="stop(); $nextTick(() => $refs.startBtn.focus())" class="{{ $btnGhost }}">{{ __('terms.gear.stop_camera') }}</button>
                    <button type="button" x-show="state === 'scanning' && torchAvailable" @click="toggleTorch()" :aria-pressed="torchOn.toString()" class="{{ $btnGhost }}">
                        Torch
                    </button>
                    <a href="#code" @click="stop()" class="inline-flex min-h-12 items-center text-sm font-medium text-primary-dark dark:text-primary underline underline-offset-2 hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('terms.gear.type_code_instead') }}</a>
                </div>
            </section>

            <details class="group border-b border-border p-5" open>
                <summary class="t-label min-h-11 cursor-pointer list-none py-2 text-text/70">{{ __('terms.gear.help_title') }}</summary>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-text">
                    <li>{{ __('terms.gear.help_1') }}</li>
                    <li>{{ __('terms.gear.help_2') }}</li>
                    <li>{{ __('terms.gear.help_3') }}</li>
                    <li>{{ __('terms.gear.help_4') }}</li>
                </ol>
            </details>

            <form method="POST" action="{{ route('equipment.scanner.code') }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false" class="p-5" novalidate>
                @csrf
                <label for="code" class="t-label text-text/70">{{ __('terms.gear.type_code') }}</label>
                <input
                    id="code"
                    name="code"
                    type="text"
                    value="{{ old('code') }}"
                    placeholder="EQ-0012"
                    maxlength="20"
                    autocomplete="off"
                    enterkeyhint="go"
                    autocapitalize="characters"
                    spellcheck="false"
                    required
                    @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                    class="mt-2 block min-h-12 w-full rounded-console border border-border bg-background px-4 font-mono text-base text-text placeholder:text-text/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
                @error('code')
                    <p id="code-error" role="alert" class="mt-2 text-sm font-medium text-accent-text">{{ $message }}</p>
                @enderror

                <button type="submit" x-bind:disabled="busy" class="{{ $btn }} mt-4">{{ __('terms.gear.find_item') }}</button>
            </form>
        </article>
    </div>
</x-app-layout>
