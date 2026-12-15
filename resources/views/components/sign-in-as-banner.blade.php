{{-- Super-admin signed in as a branch admin (App\Support\SignInAs): a strip at the very top of every admin page
     with who they are signed in as and "Back to my account". Renders nothing otherwise.
     Styled by the scoped admin build (tailwind.admin-home.config.js): its utilities only apply inside .cog-admin-home, so the
     outer div carries that class and the inner elements carry the utilities (tokens only). --}}
@if (\App\Support\SignInAs::active())
    @php($signedInAs = auth()->user())
    <div data-sign-in-as-banner role="region" aria-label="{{ __('sign_in_as.banner', ['name' => $signedInAs->name]) }}" class="cog-admin-home">
        <div class="relative z-50 border-b border-warn-bar/40 bg-warn-tint text-warn">
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2.5 sm:px-6 lg:px-8">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-warn/10" aria-hidden="true">
                    <x-tabler-icon name="arrows-exchange" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold">{{ __('sign_in_as.banner', ['name' => $signedInAs->name]) }}</p>
                    <p class="mt-0.5 text-xs opacity-80">{{ $signedInAs->branch?->name ? $signedInAs->branch->name.' · ' : '' }}{{ __('sign_in_as.banner_note') }}</p>
                </div>
                <form method="POST" action="{{ route('sign-in-as.back') }}" class="shrink-0">
                    @csrf
                    <button type="submit" data-sign-in-as-back aria-label="{{ __('sign_in_as.back') }}"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-warn px-4 text-sm font-semibold text-warn-tint transition-opacity duration-200 hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-warn focus-visible:ring-offset-2 focus-visible:ring-offset-warn-tint">
                        <x-tabler-icon name="logout" class="h-4 w-4" />
                        <span>{{ __('sign_in_as.back_short') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
