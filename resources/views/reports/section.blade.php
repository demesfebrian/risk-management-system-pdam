@php
    use App\Domain\Reports\Data\ReportCell;
    use App\Domain\Reports\Support\ReportValue;
@endphp
    {{-- Bagian pendek (ringkasan, heat map) tidak dipotong antarhalaman agar tetap terbaca utuh. --}}
    <div @class(['keep' => $section->keep || (! $document->flowing && count($section->rows) <= 15)])>
    <h2>{{ $section->title }}</h2>
    @if ($section->text !== null)
        <p class="text">{{ $section->text }}</p>
    @elseif ($section->rows === [])
        <p class="empty">{{ __('reports.empty') }}</p>
    @else
        <table @class(['data', 'compact' => count($section->columns) <= 4, 'dense' => count($section->columns) >= 16])>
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
