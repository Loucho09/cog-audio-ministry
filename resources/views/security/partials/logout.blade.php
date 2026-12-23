{{-- Log out link + hidden form, shared by the setup steps (always allowed by the middleware). --}}
<form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden" data-submit-guard>
    @csrf
</form>
<button type="submit" form="logout-form" class="imm-login-link group justify-center disabled:cursor-wait disabled:opacity-70">
    <x-loading-label :loading-text="__('security.setup.logging_out')">{{ __('security.setup.log_out') }}</x-loading-label>
</button>
