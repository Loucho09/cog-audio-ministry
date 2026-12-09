{{-- Log out link + hidden form, shared by the setup steps (always allowed by the middleware). --}}
<form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden" data-submit-guard>
    @csrf
</form>
<button type="submit" form="logout-form" class="group inline-flex min-h-11 items-center justify-center rounded-full px-3 text-sm text-text/70 underline hover:text-text focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:cursor-wait disabled:opacity-70">
    <x-loading-label :loading-text="__('security.setup.logging_out')">{{ __('security.setup.log_out') }}</x-loading-label>
</button>
