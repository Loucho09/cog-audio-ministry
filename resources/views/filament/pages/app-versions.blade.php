{{-- Admin "App versions" page (App\Filament\Pages\AppVersions): the version rules of each app, one Save for both. --}}
<x-filament-panels::page>
    <form wire:submit="save" class="grid gap-6" data-app-versions>
        {{ $this->form }}

        <div>
            <x-filament::button type="submit">{{ __('app_update.admin.save') }}</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
