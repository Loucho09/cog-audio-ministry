{{-- The main button of a form on an account page (navy pill; an arrow circle on PC) with its "Saving…" state (resources/js/submit-guard.js). --}}
@props(['saving', 'main' => true])
<button type="submit" {{ $attributes->class(['group ov-btn', 'ov-btn-main ov-btn-arrow' => $main]) }}><x-loading-label :loading-text="$saving">{{ $slot }}</x-loading-label></button>
