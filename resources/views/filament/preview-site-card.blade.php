{{-- Dashboard: the same "View site as visitor" link as the top bar. --}}
<x-filament::section
    compact
    icon="heroicon-o-eye"
    heading="See the site as a visitor"
    description="Opens the homepage exactly as visitors see it, for 30 minutes. Forms are safe: nothing is saved or sent."
    data-preview-site-card
>
    <x-slot name="afterHeader">
        <x-filament::button tag="a" :href="route('site-preview.start')" icon="heroicon-o-eye" color="gray" size="sm">
            View site as visitor
        </x-filament::button>
    </x-slot>
</x-filament::section>
