<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('terms.things.gear_stickers') }}</title>
    <style>
        /* Print-only label sheet: plain black on white hex colours on purpose (not the app theme). */
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #000; font-family: system-ui, sans-serif; }
        .bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #ccc; }
        .bar p { margin: 0; font-size: 14px; }
        .bar button { min-height: 44px; padding: 0 20px; border: 1px solid #000; border-radius: 6px; background: #fff; color: #000; font-size: 14px; cursor: pointer; }
        .sheet { display: grid; grid-template-columns: repeat(3, 63mm); grid-auto-rows: 34mm; width: 189mm; margin: 12px auto; }
        .label { display: flex; align-items: center; gap: 2mm; padding: 2mm; border: 1px dashed #888; overflow: hidden; break-inside: avoid; }
        .qr { flex: none; width: 26mm; height: 26mm; }
        .qr svg { display: block; width: 100%; height: 100%; }
        .meta { min-width: 0; }
        .name { margin: 0; font-size: 9pt; font-weight: 700; line-height: 1.15; overflow-wrap: anywhere; }
        .branch { margin: 1mm 0 0; font-size: 7pt; }
        .code, .hint { margin: 1mm 0 0; font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 6.5pt; }
        @page { size: A4; margin: 10mm 10.5mm; }
        @media print {
            .bar { display: none; }
            .sheet { margin: 0; width: 189mm; }
        }
        @media screen and (max-width: 700px) {
            .sheet { width: auto; grid-template-columns: 1fr; margin: 12px; }
        }
    </style>
    {{-- On screen only: the one admin navigation (x-admin-nav). Its scoped styles (admin-skin tokens + the .cog-admin-home build, no
         preflight) never touch the label sheet, and admin-skin.css hides the nav when printing. --}}
    <x-site.theme-script />
    @vite(['resources/css/filament/admin-skin.css', 'resources/css/filament/admin-home.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        @media screen and (min-width: 640px) { .cog-labels-screen { padding-left: 4rem; } }
        @media screen and (max-width: 639.98px) { .cog-labels-screen { padding-bottom: calc(6.5rem + env(safe-area-inset-bottom)); } }
    </style>
</head>
<body>
    <x-admin-nav current="equipment-item" />

    <div class="cog-labels-screen">
    <div class="bar">
        <p>{{ trans_choice(':count label|:count labels', $labels->count()) }}</p>
        <button type="button" onclick="window.print()">{{ __('Print') }}</button>
    </div>

    <main class="sheet">
        @foreach ($labels as $label)
            <section class="label" aria-label="{{ $label['item']->name }}">
                <div class="qr" role="img" aria-label="{{ __('QR code for :name', ['name' => $label['item']->name]) }}">{!! $label['svg'] !!}</div>
                <div class="meta">
                    <p class="name">{{ $label['item']->name }}</p>
                    <p class="branch">{{ $label['item']->branch?->name }}</p>
                    <p class="code">{{ $label['code'] }}</p>
                    <p class="hint">{{ __('Scan to borrow or bring back') }}</p>
                </div>
            </section>
        @endforeach
    </main>
    </div>
</body>
</html>
