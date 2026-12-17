@props([
    // id of the account menu panel (admin-user-menu | user-menu).
    'menuId',
    // Line under the name in the menu: the branch ("Admin · COG Dasma" for admins).
    'where' => null,
    // The email under the name (member menu).
    'email' => null,
    // Text on the log out button while it works ("Logging out…"). Only where the site's Tailwind build is loaded (member pages).
    'loadingText' => null,
    // Shown first, before the bell (x-admin-nav: the help button).
    'lead' => null,
])
{{-- Right end of the account menu, shared by x-admin-nav and x-member-nav: the bell and the initials button with its menu
     (profile, settings, password, the slot's own items, dark mode, log out). A card under the button at every size.
     Look: resources/css/admin-menu.css. Same initials as the rings on the lists (App\Support\Initials). --}}
@php
    $user = auth()->user();
    $menuLink = 'an-focus flex min-h-11 w-full items-center gap-3 rounded-full px-3 text-left text-[0.9375rem] text-text hover:bg-text/5';
    $here = fn (string $pattern) => request()->routeIs($pattern);
    $mePhoto = $user ? \App\Support\ProfilePhoto::url($user) : null;
@endphp
<div class="an-tools">
    {{ $lead }}
    <x-notification-bell variant="round" />

    <div x-data="{ open: false }" @keydown.escape.window="if (open) { open = false; $refs.chip.focus() }" @focusout="if (open && $event.relatedTarget && !$el.contains($event.relatedTarget)) open = false" class="relative">
        <button type="button" x-ref="chip" data-user-menu-button @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false" aria-haspopup="true" aria-controls="{{ $menuId }}"
            aria-label="{{ __('terms.shell.account_menu', ['name' => $user->name]) }}" @class(['an-me an-focus', 'an-me-photo' => $mePhoto])>@if ($mePhoto)<img src="{{ $mePhoto }}" alt="" width="44" height="44">@else<span aria-hidden="true">{{ \App\Support\Initials::of($user->name) }}</span>@endif</button>

        <div id="{{ $menuId }}" x-show="open" x-cloak style="display: none" @click.outside="if (! $refs.chip.contains($event.target)) open = false" class="an-menu">
            <div class="px-3 pb-2 pt-1">
                <p class="truncate font-semibold text-text">{{ $user->name }}</p>
                @if (filled($email))<p class="truncate text-sm text-muted">{{ $email }}</p>@endif
                @if (filled($where))<p class="break-words text-sm text-muted">{{ $where }}</p>@endif
            </div>
            <ul class="flex flex-col gap-0.5 border-t border-border pt-2">
                <li><a href="{{ route('profile.edit') }}" @if ($here('profile.*')) aria-current="page" @endif class="{{ $menuLink }}"><x-tabler-icon name="user" class="h-5 w-5 shrink-0 text-muted" />{{ __('Profile') }}</a></li>
                <li><a href="{{ route('settings.edit') }}" @if ($here('settings.*')) aria-current="page" @endif data-settings-link class="{{ $menuLink }}"><x-tabler-icon name="adjustments-horizontal" class="h-5 w-5 shrink-0 text-muted" />{{ __('settings.link') }}</a></li>
                <li><a href="{{ route('password.change') }}" class="{{ $menuLink }}"><x-tabler-icon name="lock" class="h-5 w-5 shrink-0 text-muted" />{{ __('Change password') }}</a></li>
                <li><a href="{{ route('problem-report.create', ['from' => request()->getRequestUri()]) }}" data-report-problem class="{{ $menuLink }}"><x-tabler-icon name="alert-circle" class="h-5 w-5 shrink-0 text-muted" />Report a problem</a></li>
                {{ $slot }}
                <li data-admin-theme class="flex min-h-11 items-center justify-between gap-3 pl-3">
                    <span class="text-[0.9375rem] text-text" aria-hidden="true">{{ __('terms.shell.theme') }}</span>
                    <x-site.theme-toggle x-on:theme-change.window="dark = $event.detail.dark" />
                </li>
                {{-- Next to Log out: the super-admin switches into a branch's admin; while switched, the way back (App\Support\SignInAs). --}}
                @if (\App\Support\SignInAs::active())
                    <li class="mt-1 border-t border-border pt-1">
                        <form method="POST" action="{{ route('sign-in-as.back') }}">
                            @csrf
                            <button type="submit" data-menu-switch-back class="{{ $menuLink }}"><x-tabler-icon name="arrows-exchange" class="h-5 w-5 shrink-0 text-muted" />{{ __('sign_in_as.back') }}</button>
                        </form>
                    </li>
                @elseif ($user->hasRole('super-admin'))
                    <li class="mt-1 border-t border-border pt-1">
                        <a href="{{ \App\Filament\Resources\Users\UserResource::getUrl('index', ['action' => 'signInAsBranch']) }}" data-menu-switch-admin class="{{ $menuLink }}"><x-tabler-icon name="arrows-exchange" class="h-5 w-5 shrink-0 text-muted" />{{ __('sign_in_as.menu') }}</a>
                    </li>
                @endif
                <li class="mt-1 border-t border-border pt-1">
                    <form method="POST" action="{{ route('logout') }}" data-submit-guard>
                        @csrf
                        <button type="submit" class="group {{ $menuLink }}"><x-tabler-icon name="logout" class="h-5 w-5 shrink-0 text-muted" />@if ($loadingText)<x-loading-label :loading-text="$loadingText">{{ __('terms.admin_home.log_out') }}</x-loading-label>@else{{ __('terms.admin_home.log_out') }}@endif</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</div>
