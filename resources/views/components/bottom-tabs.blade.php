@props([
    // key => [label, href, icon, active] from x-app-shell.
    'items',
    // True for users who can open the admin panel: "Admin" replaces "Duties".
    'admin' => false,
])
{{-- Phone tab bar (<640): Home · Duties (admins: Admin) · raised Scan button · Alerts (unread dot) · Me.
     Fixed to the bottom with safe-area padding; x-app-shell pads the content so it never covers anything. --}}
@php
    $unread = app(\App\Support\LiveNotices::class)->page(auth()->user())['unread'];
    $second = $admin ? 'admin' : 'duties';
    $tabs = [
        ['item' => $items['dashboard'], 'label' => __('terms.shell.home')],
        ['item' => $items[$second], 'label' => $items[$second]['label']],
        null,
        ['item' => $items['notifications'], 'label' => __('terms.shell.alerts'), 'dot' => true],
        ['item' => $items['profile'], 'label' => __('terms.shell.me')],
    ];
@endphp
<nav aria-label="{{ __('terms.shell.tabs') }}"
    x-data="{ unread: {{ (int) $unread }} }"
    x-effect="if ($store.notices && $store.notices.unread !== null) unread = $store.notices.unread"
    class="fixed inset-x-0 bottom-0 z-menu-backdrop border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] sm:hidden"
>
    <ul class="grid h-16 grid-cols-5 items-center">
        @foreach ($tabs as $tab)
            @if ($tab === null)
                <li class="flex justify-center">
                    <a
                        href="{{ $items['scan']['href'] }}"
                        aria-label="{{ __('terms.things.scan_gear') }}"
                        @if ($items['scan']['active']) aria-current="page" @endif
                        class="-mt-7 flex h-14 w-14 items-center justify-center rounded-full bg-button text-white shadow-card ring-4 ring-background transition-transform duration-fast active:scale-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-dark"
                    >
                        <x-tabler-icon name="qrcode" class="h-6 w-6" />
                    </a>
                </li>
            @else
                @php($item = $tab['item'])
                <li>
                    <a
                        href="{{ $item['href'] }}"
                        @if ($item['active']) aria-current="page" @endif
                        @class([
                            'flex min-h-11 flex-col items-center justify-center gap-0.5 text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-dark',
                            'font-semibold text-text' => $item['active'],
                            'text-body' => ! $item['active'],
                        ])
                    >
                        <span @class(['relative flex h-7 w-12 items-center justify-center rounded-full', 'bg-text text-background' => $item['active']])>
                            <x-tabler-icon :name="$item['icon']" class="h-5 w-5" />
                            @if ($tab['dot'] ?? false)
                                <span x-show="unread > 0" @style(['display: none' => $unread < 1]) class="absolute right-2 top-0.5 h-2.5 w-2.5 rounded-full border-2 border-surface bg-live dark:bg-live-dot" aria-hidden="true"></span>
                            @endif
                        </span>
                        <span>{{ $tab['label'] }}@if ($tab['dot'] ?? false)<span x-show="unread > 0" @style(['display: none' => $unread < 1]) class="sr-only"> {{ __('terms.shell.new') }}</span>@endif</span>
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
</nav>
