@php
    // V14 (S4d). All buttons are full pills, 48px tall. Classes written out in full (brain/Decisions/tailwind-literal-class-names.md).
    $btn = 'inline-flex min-h-12 w-full items-center justify-center rounded-full bg-button px-6 text-base font-semibold text-white transition-[filter] hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60';
    // Pills over the camera: light on the dark camera band on phone, normal ghost pills in the desktop card.
    $pill = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-white/40 px-5 text-sm font-semibold text-white transition-colors hover:border-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal sm:border-control sm:text-text sm:hover:border-primary';
    $corner = 'absolute h-6 w-6 transition-colors';
@endphp

<x-app-layout :title="__('terms.gear.scan_title')">
    {{-- Phone: the camera fills the screen between the top bar and the bottom tabs (full bleed, -mx-5 -mt-6 undo the page padding);
         the code form follows below it. Tablet and PC: one centred app card. --}}
    <div class="-mx-5 -mt-6 sm:mx-auto sm:mt-0 sm:max-w-lg">
        <article data-enter class="overflow-hidden sm:rounded-card sm:border sm:border-border sm:bg-surface sm:shadow-card">
            <header class="sr-only sm:not-sr-only sm:block sm:p-6 sm:pb-5">
                <p class="t-label text-text/70">CH &mdash; Scan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-text">{{ __('terms.gear.scan_title') }}</h1>
                <p class="mt-2 text-sm text-text/70">{{ __('terms.gear.scan_lead') }}</p>
            </header>

            {{-- Camera scanner (resources/js/equipment-scanner.js). Hidden without JavaScript; the code form below always works. --}}
            <section x-data="equipmentScanner({ origin: @js(config('app.url')) })" x-cloak aria-label="Camera scanner" class="relative sm:px-6">
                <div class="relative h-[calc(100svh-9rem-env(safe-area-inset-bottom))] min-h-[26rem] w-full overflow-hidden bg-console dark:bg-background sm:aspect-square sm:border sm:border-border sm:h-auto sm:min-h-0 sm:rounded-inner">
                    <video x-ref="video" class="h-full w-full object-cover" muted playsinline aria-hidden="true"></video>

                    <div x-show="state !== 'scanning' && state !== 'found'" class="absolute inset-0 flex items-center justify-center bg-console p-6 text-center dark:bg-background">
                        <p class="t-label text-white/70" aria-hidden="true">{{ __('terms.gear.no_signal') }}</p>
                    </div>

                    {{-- Viewfinder: a centred square (the library scans the centre two-thirds). Hairline frame + corner marks; the corners
                         light up (signal) while the camera is scanning. Sits a little higher on phone, clear of the controls. --}}
                    <div data-viewfinder class="pointer-events-none absolute left-1/2 top-[40%] aspect-square w-2/3 max-w-[18rem] -translate-x-1/2 -translate-y-1/2 sm:top-1/2 sm:max-w-none" aria-hidden="true">
                        <div class="absolute inset-0 rounded-card border border-white/30"></div>
                        <span class="{{ $corner }} left-0 top-0 rounded-tl-card border-l-2 border-t-2" :class="state === 'scanning' ? 'border-signal' : 'border-white/80'"></span>
                        <span class="{{ $corner }} right-0 top-0 rounded-tr-card border-r-2 border-t-2" :class="state === 'scanning' ? 'border-signal' : 'border-white/80'"></span>
                        <span class="{{ $corner }} bottom-0 left-0 rounded-bl-card border-b-2 border-l-2" :class="state === 'scanning' ? 'border-signal' : 'border-white/80'"></span>
                        <span class="{{ $corner }} bottom-0 right-0 rounded-br-card border-b-2 border-r-2" :class="state === 'scanning' ? 'border-signal' : 'border-white/80'"></span>
                    </div>
                </div>

                {{-- Status + controls: over the bottom of the camera on phone, below it in the desktop card. --}}
                <div class="absolute inset-x-0 bottom-0 bg-console/85 px-5 dark:bg-background/85 sm:dark:bg-transparent pb-5 pt-4 text-white sm:static sm:bg-transparent sm:px-0 sm:pb-0 sm:text-text">
                    <p class="flex items-start gap-2 font-mono text-sm text-white/90 sm:text-text/80">
                        <span class="mt-1.5 inline-block h-2 w-2 shrink-0 rounded-full" :class="state === 'scanning' ? 'bg-signal' : 'bg-white/40 sm:bg-text/30'" aria-hidden="true"></span>
                        <span x-text="hint || status"></span>
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-2 sm:mt-4 sm:gap-3">
                        <button type="button" x-ref="startBtn" x-show="canStart" @click="start(); $nextTick(() => $refs.stopBtn.offsetParent && $refs.stopBtn.focus())" class="{{ $btn }} sm:w-auto">{{ __('terms.gear.start_camera') }}</button>
                        <button type="button" x-ref="stopBtn" x-show="state === 'scanning' || state === 'starting'" @click="stop(); $nextTick(() => $refs.startBtn.focus())" class="{{ $pill }}">{{ __('terms.gear.stop_camera') }}</button>
                        <button type="button" x-show="state === 'scanning' && torchAvailable" @click="toggleTorch()" :aria-pressed="torchOn.toString()" class="{{ $pill }}">{{ __('terms.gear.torch') }}</button>
                        <button type="button" x-show="state === 'scanning' && canFlip" @click="flipCamera()" class="{{ $pill }}">{{ __('terms.gear.flip_camera') }}</button>
                        <a href="#code" @click="stop()" class="inline-flex min-h-11 items-center px-1 text-sm font-medium text-white underline underline-offset-2 hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal sm:text-primary-dark sm:dark:text-primary">{{ __('terms.gear.type_code_instead') }}</a>
                    </div>
                </div>
            </section>

            <details class="group mt-2 border-b border-border px-5 py-4 sm:mt-6 sm:border-t sm:px-6" open>
                <summary class="t-label flex min-h-11 cursor-pointer list-none items-center text-text/70">{{ __('terms.gear.help_title') }}</summary>
                <ol class="mt-2 list-decimal space-y-2 pl-5 text-sm text-text">
                    <li>{{ __('terms.gear.help_1') }}</li>
                    <li>{{ __('terms.gear.help_2') }}</li>
                    <li>{{ __('terms.gear.help_3') }}</li>
                    <li>{{ __('terms.gear.help_4') }}</li>
                </ol>
            </details>

            <form method="POST" action="{{ route('equipment.scanner.code') }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false" class="px-5 py-5 sm:p-6" novalidate>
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
                    class="mt-2 block min-h-12 w-full scroll-mt-24 rounded-full border border-control bg-background px-5 font-mono text-base text-text placeholder:text-text/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
                @error('code')
                    <p id="code-error" role="alert" class="mt-2 text-sm font-medium text-accent-text">{{ $message }}</p>
                @enderror

                <button type="submit" x-bind:disabled="busy" class="{{ $btn }} mt-4">{{ __('terms.gear.find_item') }}</button>
            </form>
        </article>
    </div>
</x-app-layout>
