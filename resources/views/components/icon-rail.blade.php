@props([
    // key => [label, href, icon, active] from x-app-shell.
    'items',
])
{{-- 64px icon rail (640+), fixed under the top bar: theme toggle on top, page icons in the middle, log out at the bottom.
     Current page = filled navy circle. Each label shows as a tooltip on hover and on keyboard focus (it is also the link's name). --}}
@php
    $group = 'flex flex-col items-center gap-1 rounded-full border border-border bg-surface p-1 shadow-card';
    $btn = 'group relative flex h-11 w-11 items-center justify-center rounded-full transition-colors duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $tip = 'pointer-events-none absolute left-full top-1/2 z-header ml-3 -translate-y-1/2 whitespace-nowrap rounded-full bg-text px-3 py-1 font-mono text-xs text-background opacity-0 motion-safe:transition-opacity motion-safe:duration-fast group-hover:opacity-100 group-focus-visible:opacity-100';
@endphp
<aside class="fixed bottom-0 left-0 top-16 z-30 hidden w-16 flex-col items-center gap-4 overflow-visible py-4 sm:flex">
    <div class="{{ $group }}">
        <x-site.theme-toggle x-on:theme-change.window="dark = $event.detail.dark" />
    </div>

    <nav aria-label="{{ __('terms.shell.rail') }}" class="{{ $group }}">
        <ul class="flex flex-col items-center gap-1">
            @foreach ($items as $key => $item)
                <li>
                    <a
                        href="{{ $item['href'] }}"
                        @if ($item['active']) aria-current="page" @endif
                        @class([$btn, 'bg-text text-background' => $item['active'], 'text-body hover:bg-text/5 hover:text-text' => ! $item['active']])
                    >
                        <x-tabler-icon :name="$item['icon']" class="h-5 w-5" />
                        <span class="{{ $tip }}">{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="mt-auto {{ $group }}">
        <form method="POST" action="{{ route('logout') }}" data-submit-guard>
            @csrf
            <button type="submit" class="{{ $btn }} text-body hover:bg-text/5 hover:text-text disabled:cursor-wait disabled:opacity-70">
                <x-tabler-icon name="logout" class="h-5 w-5" />
                <span class="{{ $tip }}">{{ __('Log out') }}</span>
            </button>
        </form>
    </div>
</aside>
