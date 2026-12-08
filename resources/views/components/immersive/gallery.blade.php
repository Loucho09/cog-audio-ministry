{{-- Gallery: a tunnel of frames (scene shape 8). Photos from the gallery_images table (Filament), first five shown.
     Real photos open the photo viewer (same behaviour as before: teleported dialog, focus trap, arrows, Escape);
     placeholders and the empty state are labelled so nothing looks like a real photo. --}}
@props(['n' => '07', 'images' => collect()])

@php
    $images = collect($images)->values()->take(5);
    $allPlaceholders = $images->isNotEmpty() && $images->every(fn ($i) => $i['placeholder']);
    $viewable = $images->reject(fn ($i) => $i['placeholder'])->values();
    $viewIndex = 0;
    $tilts = [4, -6, 6, -4, 5];
    $controlClasses = 'rounded-console border border-border bg-surface p-2.5 text-text transition-colors duration-200 hover:bg-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2';
@endphp

<x-immersive.chapter id="gallery" name="Gallery" shape="8" align="center" :wide="true" labelledby="gallery-title">
    <span class="imm-k imm-mono">{{ $n }} &middot; Gallery</span>
    <h2 id="gallery-title">Behind the board.</h2>

    @if ($images->isEmpty())
        <p>Photos coming soon.</p>
        {{-- TODO: owner to add real ministry photos in Filament (Gallery). --}}
        <ul class="imm-gal">
            @foreach ($tilts as $tilt)
                <li>
                    <figure class="imm-pending" style="--ry: {{ $tilt }}deg">
                        <span class="imm-mono">Photo pending</span>
                        <span>Crew at the board</span>
                    </figure>
                </li>
            @endforeach
        </ul>
    @else
        @if ($allPlaceholders)
            <p>Photos coming soon. These are placeholders.</p>
        @endif

        <div
            x-ignore
            data-alpine-lazy
            x-data="{
                images: @js($viewable),
                open: false,
                current: 0,
                trigger: null,
                inerted: [],
                show(i, el) {
                    this.current = i;
                    this.trigger = el;
                    this.open = true;
                    document.body.classList.add('overflow-hidden');
                    this.makeInert();
                    this.$nextTick(() => this.$refs.close.focus());
                },
                close() {
                    this.open = false;
                    document.body.classList.remove('overflow-hidden');
                    this.restoreInert();
                    this.$nextTick(() => this.trigger && this.trigger.focus());
                },
                makeInert() {
                    // The dialog is teleported to <body>; every other body child becomes inert while it is open.
                    const dialog = this.$refs.dialog;
                    Array.from(document.body.children).forEach((el) => {
                        if (el === dialog || el.tagName === 'SCRIPT' || el.hasAttribute('inert')) { return; }
                        el.setAttribute('inert', '');
                        this.inerted.push(el);
                    });
                },
                restoreInert() {
                    this.inerted.forEach((el) => el.removeAttribute('inert'));
                    this.inerted = [];
                },
                trapTab(e) {
                    const items = Array.from(this.$refs.dialog.querySelectorAll('button')).filter((el) => el.getClientRects().length > 0);
                    if (items.length === 0) { return; }
                    const first = items[0];
                    const last = items[items.length - 1];
                    const active = document.activeElement;
                    if (!this.$refs.dialog.contains(active)) {
                        e.preventDefault();
                        first.focus();
                    } else if (e.shiftKey && active === first) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && active === last) {
                        e.preventDefault();
                        first.focus();
                    }
                },
                next() { if (this.images.length > 1) { this.current = (this.current + 1) % this.images.length; } },
                prev() { if (this.images.length > 1) { this.current = (this.current - 1 + this.images.length) % this.images.length; } },
            }"
            x-on:keydown.escape.window="open && close()"
            x-on:keydown.arrow-right.window="open && next()"
            x-on:keydown.arrow-left.window="open && prev()"
        >
            <ul class="imm-gal">
                @foreach ($images as $image)
                    <li>
                        @if ($image['placeholder'])
                            <figure style="--ry: {{ $tilts[$loop->index] ?? 0 }}deg">
                                <x-skeleton-image src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" class="h-full w-full" />
                            </figure>
                        @else
                            <button type="button" class="imm-gal-btn" x-on:click="show({{ $viewIndex++ }}, $el)" aria-label="{{ $image['title'] ?: $image['alt'] }}, view larger photo">
                                <figure style="--ry: {{ $tilts[$loop->index] ?? 0 }}deg">
                                    {{-- Grid uses the WebP thumbnails; the full photo is only loaded by the viewer. --}}
                                    @if ($image['thumb'])
                                        <x-skeleton-image src="{{ $image['thumb'] }}" srcset="{{ $image['srcset'] }}" sizes="(min-width: 980px) 320px, 50vw" alt="{{ $image['alt'] }}" class="h-full w-full" />
                                    @else
                                        <x-skeleton-image src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" class="h-full w-full" />
                                    @endif
                                    <figcaption class="imm-mono" aria-hidden="true">{{ $image['title'] ?: $image['alt'] }}</figcaption>
                                </figure>
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($viewable->isNotEmpty())
                <template x-teleport="body">
                    <div
                        x-ref="dialog"
                        x-show="open"
                        x-cloak
                        x-on:keydown.tab="trapTab($event)"
                        role="dialog"
                        aria-modal="true"
                        x-bind:aria-labelledby="(images[current]?.title || images[current]?.alt) ? 'gallery-caption' : null"
                        x-bind:aria-label="(images[current]?.title || images[current]?.alt) ? null : 'Photo viewer'"
                        class="fixed inset-0 z-modal flex overflow-y-auto bg-text/95 p-4 dark:bg-background/95"
                        x-on:click.self="close()"
                    >
                        <div class="m-auto flex w-full max-w-4xl flex-col items-center" x-on:click.self="close()">
                            <figure class="flex flex-col items-center">
                                {{-- Only rendered while open, so the full-size photo is not downloaded before anyone opens the viewer. --}}
                                <template x-if="open">
                                    <img x-bind:src="images[current]?.url" x-bind:alt="images[current]?.alt ?? ''" class="max-h-[70dvh] w-auto max-w-full rounded-lg object-contain dark:brightness-90">
                                </template>
                                <figcaption id="gallery-caption" aria-live="polite" class="mt-3 text-center text-sm text-white dark:text-text" x-text="images[current]?.title || images[current]?.alt"></figcaption>
                            </figure>

                            @if ($viewable->count() > 1)
                                <div class="mt-4 flex gap-6 sm:contents">
                                    <button type="button" x-on:click="prev()" aria-label="Previous photo" class="{{ $controlClasses }} sm:absolute sm:left-4 sm:top-1/2 sm:-translate-y-1/2">
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
                                    </button>
                                    <button type="button" x-on:click="next()" aria-label="Next photo" class="{{ $controlClasses }} sm:absolute sm:right-4 sm:top-1/2 sm:-translate-y-1/2">
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                                    </button>
                                </div>
                            @endif
                        </div>

                        <button type="button" x-ref="close" x-on:click="close()" aria-label="Close photo viewer" class="{{ $controlClasses }} absolute right-4 top-4">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </template>
            @endif
        </div>
    @endif
</x-immersive.chapter>
