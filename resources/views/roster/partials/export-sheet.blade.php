{{-- Preview + download sheet (roster export S6). Opened by the selection bar's Preview button. Alpine data rosterExport
     (resources/js/roster-board.js) fetches roster.export.preview for the selected ids (sheet JSON + the printed table HTML from
     roster/export/_sheet), scales it with Fit / 100%, and downloads:
       PDF / Excel = roster.export.download fetched as a file (the server's message is shown here when it cannot, e.g. PDF not set up);
       Picture     = drawn in the browser on a canvas from the same sheet JSON, saved as {fileBase}.png.
     Deleted services in the saved selection are dropped quietly (the preview answers 404 with the missing ids). --}}
@php
    $exportConfig = [
        'previewUrl' => route('roster.export.preview'),
        'downloadUrl' => route('roster.export.download'),
        't' => [
            'pick' => __('roster.export.pick'),
            'failed' => __('roster.ui.failed'),
            'dropped' => __('roster.ui.dropped'),
            'download' => __('roster.ui.download', ['type' => ':type']),
            'types' => ['pdf' => __('roster.ui.type_pdf'), 'png' => __('roster.ui.type_png'), 'csv' => __('roster.ui.type_csv')],
            'downloadFailed' => __('roster.ui.download_failed'),
            'downloaded' => __('roster.ui.downloaded', ['file' => ':file']),
            'preacher' => __('roster.export.preacher'),
            'footer' => __('roster.export.footer'),
            'updated' => __('roster.export.updated', ['date' => ':date']),
        ],
    ];
    $types = [
        'pdf' => ['file-text', __('roster.ui.type_pdf'), __('roster.ui.type_pdf_hint')],
        'png' => ['photo', __('roster.ui.type_png'), __('roster.ui.type_png_hint')],
        'csv' => ['table', __('roster.ui.type_csv'), __('roster.ui.type_csv_hint')],
    ];
    $plural = fn (string $key) => explode('|', __('roster.ui.'.$key));
@endphp

<x-sheet id="export" bare size="xl" :title="__('roster.ui.dl_title')">
    <div data-export x-data="rosterExport(@js($exportConfig))" x-on:roster-export-open.window="load()" class="rx-dl-grid">
        <span class="rx-grab" aria-hidden="true"></span>
        <aside class="rx-dl-side">
            <div class="rx-mh-l">
                <span class="rx-mh-icon" aria-hidden="true"><x-tabler-icon name="download" class="h-[18px] w-[18px]" /></span>
                <div class="min-w-0">
                    <h2 id="export-title" tabindex="-1" autofocus class="text-2xl font-extrabold tracking-tight focus:outline-none">{{ __('roster.ui.dl_title') }}</h2>
                    <p class="rx-mh-sub" x-text="range"></p>
                </div>
            </div>

            <p class="rx-grp-h" id="export-type">{{ __('roster.ui.file_type') }}</p>
            <div class="rx-fopts" role="radiogroup" aria-labelledby="export-type" data-export-types>
                @foreach ($types as $value => [$icon, $label, $hint])
                    <label class="rx-opt">
                        <input type="radio" name="export-format" value="{{ $value }}" x-model="fmt" @checked($value === 'pdf')>
                        <span class="rx-fo">
                            <span class="rx-fi" aria-hidden="true"><x-tabler-icon :name="$icon" class="h-5 w-5" /></span>
                            <span><b>{{ $label }}</b><small>{{ $hint }}</small></span>
                        </span>
                    </label>
                @endforeach
            </div>

            <p class="rx-grp-h" id="export-look">{{ __('roster.ui.look') }}</p>
            <div class="rx-swatches" role="radiogroup" aria-labelledby="export-look" data-export-looks>
                <label class="rx-opt">
                    <input type="radio" name="export-look" value="classic" x-bind:checked="look === 'classic'" x-on:change="setLook('classic')" checked>
                    <span class="rx-sw"><i class="rx-sw-y" aria-hidden="true"><b></b><b></b><b></b></i>{{ __('roster.ui.look_classic') }}</span>
                </label>
                <label class="rx-opt">
                    <input type="radio" name="export-look" value="ministry" x-bind:checked="look === 'ministry'" x-on:change="setLook('ministry')">
                    <span class="rx-sw"><i class="rx-sw-b" aria-hidden="true"><b></b><b></b><b></b></i>{{ __('roster.ui.look_ministry') }}</span>
                </label>
            </div>

            <div class="rx-facts" x-show="sheet" x-cloak aria-live="polite" data-export-facts>
                <div><b x-text="sheet?.services"></b><small x-text="sheet?.services === 1 ? @js($plural('fact_services')[0]) : @js($plural('fact_services')[1])"></small></div>
                <div><b x-text="sheet?.people"></b><small x-text="sheet?.people === 1 ? @js($plural('fact_people')[0]) : @js($plural('fact_people')[1])"></small></div>
                <div x-bind:class="sheet?.emptySpots > 0 && 'is-warn'"><b x-text="sheet?.emptySpots"></b><small x-text="sheet?.emptySpots === 1 ? @js($plural('fact_empty')[0]) : @js($plural('fact_empty')[1])"></small></div>
                <p class="rx-note" x-show="sheet?.emptySpots > 0"><x-tabler-icon name="info-circle" class="h-3.5 w-3.5" />{{ __('roster.ui.empty_note') }}</p>
            </div>

            <div class="rx-dl-actions">
                <p class="rx-error text-center" role="status" aria-live="polite" x-text="status" x-show="status" x-cloak data-export-status></p>
                <button type="button" class="rx-btn rx-btn-primary rx-btn-lg rx-btn-full" x-on:click="download()" x-bind:disabled="state !== 'ready' || busy" data-export-download>
                    <x-tabler-icon name="download" class="h-[18px] w-[18px]" /><span x-text="goLabel">{{ __('roster.ui.download', ['type' => __('roster.ui.type_pdf')]) }}</span>
                </button>
                <button type="button" class="rx-link" x-on:click="hide()"><x-tabler-icon name="chevron-left" class="h-4 w-4" />{{ __('roster.ui.back') }}</button>
            </div>
        </aside>

        <section class="rx-dl-stage" aria-label="{{ __('roster.ui.preview_label') }}">
            <div class="rx-stage-bar">
                <span class="rx-mono">{{ __('roster.ui.page') }}</span>
                <span class="rx-zoom" role="group" aria-label="{{ __('roster.ui.zoom') }}">
                    <button type="button" x-on:click="setZoom('fit')" x-bind:aria-pressed="(zoom === 'fit').toString()" aria-pressed="true">{{ __('roster.ui.fit') }}</button>
                    <button type="button" x-on:click="setZoom(1)" x-bind:aria-pressed="(zoom !== 'fit').toString()" aria-pressed="false">{{ __('roster.ui.actual') }}</button>
                </span>
                <button type="button" class="rx-x" x-on:click="hide()" aria-label="{{ __('terms.sheet.close') }}"><x-tabler-icon name="x" class="h-[18px] w-[18px]" /></button>
            </div>
            <div class="rx-stage" x-ref="stage" data-export-stage>
                <p class="rx-stage-msg" x-show="state === 'loading'" role="status" aria-live="polite">{{ __('roster.ui.loading') }}</p>
                <div class="rx-stage-msg" x-show="state === 'error'" x-cloak role="alert">
                    <p x-text="message"></p>
                    <button type="button" class="rx-btn rx-btn-sm mt-3" x-on:click="load()">{{ __('roster.ui.try_again') }}</button>
                </div>
                <div class="rx-scaler" x-ref="scaler" x-show="state === 'ready'" x-cloak>
                    <div class="rx-paper" x-ref="paper" x-html="html"></div>
                </div>
            </div>
            <p class="rx-dl-sum" x-text="fileName"></p>
        </section>
    </div>
</x-sheet>
