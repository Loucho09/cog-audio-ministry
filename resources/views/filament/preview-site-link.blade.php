{{-- Top bar: open the public site exactly as a visitor sees it (App\Support\SitePreview, 30 minutes). Icon only on phones. --}}
<x-filament::button
    tag="a"
    :href="route('site-preview.start')"
    icon="heroicon-o-eye"
    color="gray"
    size="sm"
    outlined
    labeled-from="sm"
    data-preview-site-link
    :tooltip="__('Opens the homepage as visitors see it, for 30 minutes')"
>
    View site as visitor
</x-filament::button>
