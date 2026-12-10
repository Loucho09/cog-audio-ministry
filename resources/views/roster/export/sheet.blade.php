{{-- Standalone print page for the PDF renderer (dompdf). Same table markup as the preview: roster/export/_sheet. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $sheet->title }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; }
    </style>
</head>
<body>
    @include('roster.export._sheet', ['sheet' => $sheet, 'look' => $look])
</body>
</html>
