<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $document->title }}</title>
    <style>
        @page { margin: 18mm 12mm 16mm 12mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 7.5pt; color: #171717; }
        .org { font-size: 9pt; color: #525252; margin: 0; }
        h1 { font-size: 14pt; margin: 2px 0 8px; }
        h2 { font-size: 10pt; margin: 14px 0 6px; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        .meta { width: auto; margin-bottom: 6px; }
        .meta td { padding: 1px 12px 1px 0; vertical-align: top; }
        .meta .label { color: #525252; }
        .data th, .data td { border: 0.5pt solid #d4d4d4; padding: 3px 4px; vertical-align: top; text-align: left; }
        .data thead th { background: #f2f2f2; font-weight: bold; }
        .data tfoot td { font-weight: bold; background: #fafafa; }
        .data tr { page-break-inside: avoid; }
        .num { text-align: right !important; white-space: nowrap; }
        .data thead th.num { white-space: normal; }
        .data.dense { font-size: 6pt; }
        .data.dense th, .data.dense td { padding: 2px 3px; }
        .note, .empty { color: #525252; margin: 4px 0 0; }
        .cell-colored { text-align: center !important; white-space: pre-line; }
        .signatures { margin-top: 24px; page-break-inside: avoid; }
        .signatures td { width: 50%; height: 60px; vertical-align: top; }
        .data.compact { width: auto; min-width: 45%; }
        .keep { page-break-inside: avoid; }
        .text { white-space: pre-line; margin: 0; }
        .page-break { page-break-after: always; }
        .banner { border: 1pt solid #b91c1c; color: #b91c1c; font-weight: bold; padding: 4px 8px; margin: 0 0 8px; }
        .flowing h2 { margin: 7px 0 3px; }
        .flowing .data th, .flowing .data td { padding: 2px 4px; }
        .flowing .signatures { margin-top: 10px; }
    </style>
</head>
<body @class(['flowing' => $document->flowing])>
    <p class="org">{{ $organization }}</p>
    <h1>{{ $document->title }}</h1>
    @if ($document->banner !== null)
        <p class="banner">{{ $document->banner }}</p>
    @endif
    <table class="meta">
        {{-- Laporan yang dibatasi jumlah halamannya memakai dua pasang keterangan per baris. --}}
        @foreach (array_chunk($document->meta, $document->flowing ? 2 : 1) as $pair)
            <tr>
                @foreach ($pair as $meta)
                    <td class="label">{{ $meta['label'] }}</td><td>{{ $meta['value'] }}</td>
                @endforeach
            </tr>
        @endforeach
    </table>

    @foreach (array_filter($document->sections, fn ($section) => ! $section->attachment) as $section)
        @include('reports.section')
    @endforeach

    @if ($document->signatures !== [])
        <table class="signatures">
            <tr>
                @foreach ($document->signatures as $signature)
                    <td>{{ $signature }}<br><br><br><br>(..............................)&nbsp;&nbsp;{{ __('reports.signature_date') }}: ..............</td>
                @endforeach
            </tr>
        </table>
    @endif

    @foreach (array_values(array_filter($document->sections, fn ($section) => $section->attachment)) as $index => $section)
        @if ($index === 0)
            <div class="page-break"></div>
        @endif
        @include('reports.section')
    @endforeach
</body>
</html>