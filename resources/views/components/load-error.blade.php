{{-- "Couldn't load your duties" card: Retry (reloads the page) and Contact audio head (the member's branch page with its contact details).
     For a part that loads after the page; part 3 of the member UI work wires it up. what = what did not load, in words ("your duties"). --}}
@props(['what'])

<x-member-state tone="error" icon="alert-circle" :title="__('terms.states.error_title', ['what' => $what])" :hint="__('terms.states.error_hint')" role="alert" {{ $attributes }}>
    <button type="button" onclick="location.reload()" class="ov-btn ov-btn-main" data-retry><x-tabler-icon name="refresh" />{{ __('terms.states.retry') }}</button>
    @unless (auth()->user()?->isAdminRole())
        <a href="{{ route('member.page', 'branch') }}" class="ov-link" data-contact>{{ __('terms.states.contact') }}</a>
    @endunless
</x-member-state>
