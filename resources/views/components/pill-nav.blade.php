@props([
    // key => [label, href, icon, active] from x-app-shell.
    'items',
])
{{-- PC pill nav (1024+). The filled navy pill sits under the current page and slides to a link when it is clicked
     (Alpine measures the link; CSS moves it). Reduced motion: no slide. Without JS the current link keeps its own fill. --}}
@php
    $current = collect($items)->search(fn ($item) => $item['active']) ?: null;
@endphp
<nav
    aria-label="{{ __('terms.shell.main_nav') }}"
    x-data="{
        current: @js($current),
        left: 0,
        width: 0,
        ready: false,
        move(el) {
            if (! el) { this.ready = false; return; }
            this.left = el.offsetLeft;
            this.width = el.offsetWidth;
            this.ready = true;
        },
        sync() { this.move(this.$refs.list.querySelector('[data-pill=' + JSON.stringify(this.current ?? '') + ']')); },
    }"
    x-init="$nextTick(() => sync()); document.fonts && document.fonts.ready.then(() => sync())"
    @resize.window.debounce.150ms="sync()"
    class="rounded-full border border-border bg-surface p-1 shadow-card"
>
    <div x-ref="list" class="relative">
        <span
            aria-hidden="true"
            x-show="ready"
            x-cloak
            class="pointer-events-none absolute inset-y-0 left-0 block rounded-full bg-text motion-safe:transition-[transform,width] motion-safe:duration-base motion-safe:ease-out-soft"
            :style="`transform: translateX(${left}px); width: ${width}px`"
        ></span>
        <ul class="flex items-center gap-0.5">
        @foreach ($items as $key => $item)
            <li>
                <a
                    href="{{ $item['href'] }}"
                    data-pill="{{ $key }}"
                    @if ($item['active']) aria-current="page" @endif
                    @click="current = @js($key); move($el)"
                    @class([
                        'relative flex min-h-10 items-center whitespace-nowrap rounded-full px-3.5 text-sm font-medium transition-colors duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark xl:px-4',
                        'bg-text text-background' => $item['active'],
                        'text-body hover:text-text' => ! $item['active'],
                    ])
                    :class="{ 'bg-text': ! ready && current === @js($key), 'text-background': current === @js($key), 'text-body hover:text-text': current !== @js($key) }"
                >{{ $item['label'] }}</a>
            </li>
        @endforeach
        </ul>
    </div>
</nav>
