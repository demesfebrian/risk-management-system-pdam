@php
    use App\Domain\Reports\Data\ReportCell;
    use App\Domain\Reports\Support\ReportValue;
@endphp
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
        .meta td:first-child { color: #525252; }
        .data th, .data td { border: 0.5pt solid #d4d4d4; padding: 3px 4px; vertical-align: top; text-align: left; }
        .data thead th { background: #f2f2f2; font-weight: bold; }
        .data tfoot td { font-weight: bold; background: #fafafa; }
        .data tr { page-break-inside: avoid; }
        .num { text-align: right !important; white-space: nowrap; }
        .note, .empty { color: #525252; margin: 4px 0 0; }
        .cell-colored { text-align: center !important; }
        .data.compact { width: auto; min-width: 45%; }
        .keep { page-break-inside: avoid; }
    </style>
</head>
<body>
    <p class="org">{{ $organization }}</p>
    <h1>{{ $document->title }}</h1>
    <table class="meta">
        @foreach ($document->meta as $meta)
            <tr><td>{{ $meta['label'] }}</td><td>{{ $meta['value'] }}</td></tr>
        @endforeach
    </table>

    @foreach ($document->sections as $section)
        {{-- Bagian pendek (ringkasan, heat map) tidak dipotong antarhalaman agar tetap terbaca utuh. --}}
        <div @class(['keep' => count($section->rows) <= 15])>
        <h2>{{ $section->title }}</h2>
        @if ($section->rows === [])
            <p class="empty">{{ __('reports.empty') }}</p>
        @else
            <table @class(['data', 'compact' => count($section->columns) <= 4])>
                <thead>
                    <tr>
                        @foreach ($section->columns as $column)
                            <th @class(['num' => $column->type->isNumeric()])>{{ $column->label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($section->rows as $row)
                        <tr>
                            @foreach ($row as $index => $value)
                                @php($column = $section->columns[$index])
                                @if ($value instanceof ReportCell)
                                    <td class="cell-colored" style="background: {{ $value->background }}; color: {{ $value->textColor }};">{{ ReportValue::text($value, $column->type) }}</td>
                                @else
                                    <td @class(['num' => $column->type->isNumeric() && is_numeric($value)])>{{ ReportValue::text($value, $column->type) }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                @if ($section->footer !== null)
                    <tfoot>
                        <tr>
                            @foreach ($section->footer as $index => $value)
                                <td @class(['num' => $section->columns[$index]->type->isNumeric() && is_numeric($value)])>{{ ReportValue::text($value, $section->columns[$index]->type) }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        @endif
        @if ($section->note !== null)
            <p class="note">{{ $section->note }}</p>
        @endif
        </div>
    @endforeach
</body>
</html>