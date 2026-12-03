{{-- Admin home navigation icons, drawn as in the design lock (docs/design/admin-dashboard/reference). $name: overview | board | members | news | more | plus. $class sizes it. --}}
<svg class="{{ $class ?? 'h-[1.375rem] w-[1.375rem]' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $name === 'plus' ? 2 : 1.8 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('overview')<path d="M4 21V14M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"></path>@break
        @case('board')<rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path>@break
        @case('members')<circle cx="9" cy="8" r="4"></circle><path d="M1 21c1-4 4-6 8-6s7 2 8 6M17 4a4 4 0 0 1 0 8"></path>@break
        @case('news')<path d="M3 11l18-5v12L3 14v-3z"></path><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path>@break
        @case('plus')<path d="M12 5v14M5 12h14"></path>@break
        @default<circle cx="5" cy="12" r="1.5"></circle><circle cx="12" cy="12" r="1.5"></circle><circle cx="19" cy="12" r="1.5"></circle>
    @endswitch
</svg>
