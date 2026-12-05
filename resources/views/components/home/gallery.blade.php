@props(['images' => collect()])

@php
    $images = collect($images)->values();
    $allPlaceholders = $images->isNotEmpty() && $images->every(fn ($i) => $i['placeholder']);
    // Only real photos open in the lightbox; placeholders stay plain images.
    $viewable = $images->reject(fn ($i) => $i['placeholder'])->values();
    $viewIndex = 0;
    $controlClasses = 'rounded-console border border-border bg-surface p-2.5 text-text transition-colors duration-200 hover:bg-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2';
    $tileClasses = 'aspect-[4/3] w-full rounded-console border border-border';
@endphp

<x-section id="gallery">
    <div data-fx="fader-heading">
        <x-section-heading
            id="gallery"
            channel="05"
            eyebrow="Gallery"
            title="Behind the board."
            :description="$allPlaceholders ? 'Photos coming soon. These are placeholders.' : null"
        />
    </div>

    {{-- Real photos: one horizontal track on every size. Phones and tablets swipe it (CSS scroll-snap, full bleed to the
         screen edge, the next photo peeks in); from lg the motion layer pins it and scrubs it sideways. --}}
    @if ($images->isEmpty())
        <div class="mt-12 lg:mt-16">
            <p class="font-mono text-sm text-body">Photos coming soon.</p>
            {{-- TODO: owner to add real ministry photos in Filament (Gallery). --}}
            {{-- Placeholders are a plain grid on every screen size; only real photos pin and scroll sideways. --}}
            <ul class="mt-6 grid grid-cols-2 gap-6 lg:grid-cols-4 lg:gap-8">
                @foreach (range(1, 4) as $n)
                    <li class="flex aspect-[4/3] flex-col items-start justify-end gap-1 rounded-console border border-dashed border-border bg-surface p-4">
                        <span class="t-label text-muted">Photo pending</span>
                        <span class="font-mono text-xs text-body">Crew at the board</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @elseif ($allPlaceholders)
        <ul class="mt-12 grid grid-cols-2 gap-6 lg:mt-16 lg:grid-cols-4 lg:gap-8">
            @foreach ($images as $image)
                <li>
                    <x-skeleton-image src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" class="{{ $tileClasses }}"/>
                </li>
            @endforeach
        </ul>
    @else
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
                        // The dialog is teleported to <body>, so it is a direct child there.
                        // Every other body child (skip link, header, main, footer) becomes inert.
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
                @if ($images->count() > 1)
                    <p class="t-label mt-12 text-muted sm:hidden" aria-hidden="true">Swipe for more &rarr;</p>
                @endif
                {{-- The scroll strip is a focusable region, so keyboard users can scroll it with the arrow keys even when
                     it holds only placeholders (nothing focusable inside). The list inside is max-content wide, so the
                     strip's end padding is kept after the last photo. --}}
                <div
                    data-gallery-track
                    role="region"
                    aria-label="Photos, scroll sideways for more"
                    tabindex="0"
                    class="{{ $images->count() > 1 ? 'mt-4 sm:mt-12' : 'mt-12' }} -mx-5 snap-x snap-mandatory scroll-px-5 overflow-x-auto overscroll-x-contain rounded-console px-5 pb-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-signal sm:-mx-6 sm:scroll-px-6 sm:px-6 lg:mx-0 lg:mt-16 lg:snap-proximity lg:scroll-px-0 lg:px-0"
                    data-fx="hscroll"
                >
                <ul class="flex w-max gap-4 lg:gap-8">
                    @foreach ($images as $image)
                        @php
                            // Rendered width: most of the screen on phones, under half on tablets, a fixed track card on desktop.
                            $sizes = '(min-width: 1024px) 26rem, (min-width: 640px) 45vw, 82vw';
                        @endphp
                        <li class="aspect-[4/3] w-[82vw] shrink-0 snap-start sm:w-[45vw] lg:w-[26rem]">
                            @if ($image['placeholder'])
                                <x-skeleton-image src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" class="h-full w-full rounded-console border border-border"/>
                            @else
                                <button
                                    type="button"
                                    x-on:click="show({{ $viewIndex++ }}, $el)"
                                    aria-label="{{ $image['title'] ?: $image['alt'] }}, view larger photo"
                                    class="photo-tone group relative block h-full w-full rounded-console border border-border bg-text/5 transition-colors duration-300 hover:border-primary/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background"
                                >
                                    {{-- Grid uses the WebP thumbnails; the full photo is only loaded by the lightbox. Lazy: far below the fold. --}}
                                    @if ($image['thumb'])
                                        <x-skeleton-image src="{{ $image['thumb'] }}" srcset="{{ $image['srcset'] }}" sizes="{{ $sizes }}" alt="{{ $image['alt'] }}" class="h-full w-full"/>
                                    @else
                                        <x-skeleton-image src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" class="h-full w-full"/>
                                    @endif
                                    {{-- Mono caption over a soft fade (no hard bar). Decorative: the button's aria-label already names the photo. --}}
                                    <span aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 z-10 bg-gradient-to-t from-black/70 via-black/30 to-transparent px-3 pb-2.5 pt-12 text-left font-mono text-[11px] uppercase tracking-[0.12em] text-white">
                                        <span class="line-clamp-1">{{ $image['title'] ?: $image['alt'] }}</span>
                                    </span>
                                </button>
                            @endif
                        </li>
                    @endforeach
                </ul>
                </div>

                {{-- Teleported to <body> so the fixed dialog is not trapped inside this section's stacking context
                     (the section uses isolate, and the navbar sits above it at z-50). The dialog uses z-modal. --}}
                <template x-teleport="body">
                    <div
                        x-ref="dialog"
                        x-show="open"
                        x-cloak
                        x-on:keydown.tab="trapTab($event)"
                        role="dialog"
                        aria-modal="true"
                        data-lenis-prevent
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
                                {{-- Below the image on small screens; overlaid at the sides from sm up. --}}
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
            </div>
    @endif
</x-section>
