<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('roster.poster.title') }}</title>
    <style>
        /* Print-only poster: plain black on white hex colours on purpose (not the app theme), like the gear stickers. */
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #000; font-family: system-ui, sans-serif; }
        .poster { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8mm; width: 190mm; min-height: 270mm; margin: 0 auto; padding: 12mm; text-align: center; }
        .poster h1 { margin: 0; font-size: 34pt; line-height: 1.1; }
        .poster .lead { margin: 0; font-size: 16pt; }
        .qr { width: 120mm; height: 120mm; }
        .qr svg { display: block; width: 100%; height: 100%; }
        .scan { margin: 0; font-size: 18pt; font-weight: 700; }
        .url { margin: 0; font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 12pt; overflow-wrap: anywhere; }
        @page { size: A4; margin: 10mm; }
        @media screen and (max-width: 700px) {
            .poster { width: auto; min-height: 0; padding: 24px 16px; }
            .qr { width: 70vw; height: 70vw; }
            .poster h1 { font-size: 26pt; }
        }
    </style>
    <x-site.theme-script />
    @vite(['resources/css/filament/admin-skin.css', 'resources/css/filament/admin-home.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        @media screen and (max-width: 1023.98px) { .cog-labels-screen { padding-bottom: calc(6.5rem + env(safe-area-inset-bottom)); } }
        @media screen {
            body { background-color: rgb(var(--color-background)); }
            .cog-labels-wrap { max-width: 48rem; margin: 0 auto; padding: 1rem; }
            .cog-labels-paper { margin-top: 1rem; overflow-x: auto; border: 1px solid rgb(var(--color-border)); border-radius: var(--radius-card); background-color: white; box-shadow: var(--shadow-card); }
        }
        @media print { [data-poster-toolbar] { display: none; } .cog-labels-wrap { padding: 0; } }
    </style>
</head>
<body>
    <x-admin-nav current="join-application" />

    <div class="cog-labels-screen">
    <div class="cog-labels-wrap">
    <div class="cog-admin-home" data-poster-toolbar>
        <x-card look="app">
            <h1 class="text-2xl font-semibold text-text">{{ __('roster.poster.title') }}</h1>
            <p class="mt-2 text-sm text-text/80">{{ __('roster.poster.hint') }}</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <x-button look="app" class="flex-1 sm:flex-none" onclick="window.print()" data-poster-print>{{ __('Print') }}</x-button>
                <x-button look="app" variant="ghost" class="whitespace-nowrap" :href="\App\Filament\Resources\JoinApplications\JoinApplicationResource::getUrl('index')">{{ __('roster.poster.back') }}</x-button>
            </div>
        </x-card>
    </div>

    <div class="cog-labels-paper">
        <main class="poster" data-join-poster>
            <h1>{{ __('roster.poster.heading') }}</h1>
            <p class="lead">{{ __('roster.poster.lead') }}</p>
            <div class="qr" role="img" aria-label="{{ __('roster.poster.qr_label') }}">{!! $svg !!}</div>
            <p class="scan">{{ __('roster.poster.scan') }}</p>
            <p class="url">{{ $url }}</p>
        </main>
    </div>
    </div>
    </div>
</body>
</html>
