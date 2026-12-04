{{-- Destructive action: the Simple UX kit danger button (x-ux-button danger, accent-text outline, AA in both themes). Submit by default. Pass loading-text to show a spinner while the form submits. --}}
@props(['loadingText' => null])

<x-ux-button variant="danger" type="submit" {{ $attributes->class(['shrink-0 disabled:cursor-wait disabled:opacity-70', 'group' => filled($loadingText)]) }}>
    @if (filled($loadingText))
        <x-loading-label :loading-text="$loadingText">{{ $slot }}</x-loading-label>
    @else
        {{ $slot }}
    @endif
</x-ux-button>
