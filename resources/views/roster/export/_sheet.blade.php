{{--
    The printed schedule (roster export). Shared by the preview fragment and the PDF page (sheet.blade.php).
    A printed document, not a site page, so it keeps the owner's spreadsheet colors (brain/Decisions/roster-export-decisions.md #5).
    Inline styles only: dompdf has no CSS grid, and the preview fragment must not leak styles into the board.
    Needs: $sheet (App\Support\Roster\ScheduleSheet), $look ('classic' | 'ministry').
--}}
@php
    $c = ($look ?? 'classic') === 'ministry'
        ? ['title' => '#0F172A', 'titleText' => '#FFFFFF', 'date' => '#E0F2FE', 'head' => '#E0F2FE', 'role' => '#F8FAFC', 'preacher' => '#E0F2FE', 'border' => '#CBD5E1', 'text' => '#0F172A']
        : ['title' => '#FFF200', 'titleText' => '#000000', 'date' => '#FFD966', 'head' => '#FFE699', 'role' => '#D9EAD3', 'preacher' => '#FFF200', 'border' => '#000000', 'text' => '#000000'];
    $cell = 'border:1px solid '.$c['border'].';padding:4px 6px;font-size:10px;text-align:center;vertical-align:middle;';
    $roleCell = $cell.'background:'.$c['role'].';font-weight:bold;text-align:left;white-space:nowrap;';
    $pairs = array_chunk($sheet->days, 2);
@endphp
<div class="roster-sheet" style="font-family:Arial,Helvetica,sans-serif;color:{{ $c['text'] }};background:#FFFFFF;">
    <div style="background:{{ $c['title'] }};color:{{ $c['titleText'] }};border:1px solid {{ $c['border'] }};padding:8px;text-align:center;font-weight:bold;font-size:15px;letter-spacing:0.5px;">
        {{ $sheet->title }}
    </div>

    <table style="width:100%;border-collapse:separate;border-spacing:0 10px;margin-top:4px;">
        @foreach ($pairs as $pair)
            <tr>
                @foreach ($pair as $i => $day)
                    <td style="width:50%;vertical-align:top;{{ $i === 0 ? 'padding-right:6px;' : 'padding-left:6px;' }}">
                        <table style="width:100%;border-collapse:collapse;page-break-inside:avoid;">
                            <tr>
                                <th colspan="{{ count($day->columns) + 1 }}" style="{{ $cell }}background:{{ $c['date'] }};font-size:11px;font-weight:bold;">{{ $day->label }}</th>
                            </tr>
                            <tr>
                                <th style="{{ $cell }}background:{{ $c['head'] }};"></th>
                                @foreach ($day->columns as $column)
                                    <th style="{{ $cell }}background:{{ $c['head'] }};font-weight:bold;">{{ $column->header }}</th>
                                @endforeach
                            </tr>
                            @if ($day->hasPreacher())
                                <tr>
                                    <td style="{{ $cell }}background:{{ $c['preacher'] }};font-weight:bold;text-align:left;">{{ __('roster.export.preacher') }}</td>
                                    @foreach ($day->columns as $column)
                                        <td style="{{ $cell }}background:{{ $c['preacher'] }};font-weight:bold;">{{ $column->preacher }}</td>
                                    @endforeach
                                </tr>
                            @endif
                            @foreach ($day->rows as $row)
                                <tr>
                                    <td style="{{ $roleCell }}">{{ $row->role }}</td>
                                    @foreach ($row->cells as $text)
                                        <td style="{{ $cell }}">{{ $text }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </table>
                    </td>
                @endforeach
                @if (count($pair) === 1)
                    <td style="width:50%;"></td>
                @endif
            </tr>
        @endforeach
    </table>

    <table style="width:100%;border-collapse:collapse;margin-top:6px;font-size:9px;">
        <tr>
            <td style="text-align:left;">{{ __('roster.export.footer') }}</td>
            <td style="text-align:right;">{{ __('roster.export.updated', ['date' => $sheet->updated]) }}</td>
        </tr>
    </table>
</div>
