{{-- Second action on app pages: the Simple UX kit outline button (x-ux-button ghost). Button type by default (not submit). Pass type="submit" and loading-text to use it in a form. --}}
@props(['loadingText' => null, 'type' => 'button'])

<x-ux-button variant="ghost" :type="$type" {{ $attributes->class(['shrink-0 disabled:cursor-wait disabled:opacity-70', 'group' => filled($loadingText)]) }}>
    @if (filled($loadingText))
        <x-loading-label :loading-text="$loadingText">{{ $slot }}</x-loading-label>
    @else
        {{ $slot }}
    @endif
</x-ux-button>
