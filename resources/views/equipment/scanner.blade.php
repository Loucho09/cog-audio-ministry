@php
    $btn = 'inline-flex min-h-12 w-full items-center justify-center rounded-console bg-primary-dark px-6 text-base font-semibold text-surface transition-opacity hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-not-allowed disabled:opacity-60';
@endphp

<x-app-layout title="Scan gear">
    <div class="mx-auto max-w-lg">
        <article class="rounded-console border border-border bg-surface">
            <header class="border-b border-border p-5">
                <p class="t-label text-text/70">CH &mdash; Scan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-text">Scan gear</h1>
                <p class="mt-2 text-sm text-text/70">Type the code printed on the equipment label.</p>
            </header>

            {{-- Slice 2: the camera scanner mounts here. --}}
            <div id="scanner-root"></div>

            <form method="POST" action="{{ route('equipment.scanner.code') }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false" class="p-5" novalidate>
                @csrf
                <label for="code" class="t-label text-text/70">Type the code</label>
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

                <button type="submit" x-bind:disabled="busy" class="{{ $btn }} mt-4">Find item</button>
            </form>
        </article>
    </div>
</x-app-layout>
