{{--
    Main action on app pages (member, auth, profile). Same flat look as the Simple UX kit button (x-ux-button primary):
    rounded-console, 1px border, no shadow or lift. Submit by default.
    Pass loading-text="Saving…" to show a spinner and that label while the form submits (resources/js/submit-guard.js).
--}}
@props(['loadingText' => null])

<x-ux-button variant="primary" type="submit" {{ $attributes->class(['shrink-0 disabled:cursor-wait disabled:opacity-70', 'group' => filled($loadingText)]) }}>
    @if (filled($loadingText))
        <x-loading-label :loading-text="$loadingText">{{ $slot }}</x-loading-label>
    @else
        {{ $slot }}
    @endif
</x-ux-button>
