{{-- Super-admin signed in as a branch admin (App\Support\SignInAs): a strip at the very top of every admin and member page
     with who they are signed in as and "Back to my account". Renders nothing otherwise. --}}
@if (\App\Support\SignInAs::active())
    <div data-sign-in-as-banner role="region" aria-label="{{ __('sign_in_as.banner', ['name' => auth()->user()->name]) }}"
        class="relative z-50 border-b border-amber-500/25 bg-amber-50 text-sm text-amber-900 dark:border-amber-400/20 dark:bg-console dark:text-amber-200">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-3 py-2 sm:px-6 lg:px-8">
            <p class="min-w-0">
                <strong class="font-semibold">{{ __('sign_in_as.banner', ['name' => auth()->user()->name]) }}</strong>
                <span class="opacity-80">{{ auth()->user()->branch?->name ? '· '.auth()->user()->branch->name.'. ' : '' }}{{ __('sign_in_as.banner_note') }}</span>
            </p>
            <form method="POST" action="{{ route('sign-in-as.back') }}">
                @csrf
                <button type="submit" data-sign-in-as-back
                    class="inline-flex min-h-9 items-center rounded-full bg-amber-500/15 px-3 font-medium transition-colors duration-200 hover:bg-amber-500/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                    {{ __('sign_in_as.back') }}
                </button>
            </form>
        </div>
    </div>
@endif
