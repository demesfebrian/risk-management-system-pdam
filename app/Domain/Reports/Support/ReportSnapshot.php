<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ColumnType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

// Isi laporan terbit disimpan sebagai data, sehingga layar, PDF, dan Excel selalu berasal dari angka yang sama.
final class ReportSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public static function pack(ReportDocument $document): array
    {
        return [
            'title' => $document->title,
            'meta' => $document->meta,
            'signatures' => $document->signatures,
            'flowing' => $document->flowing,
            'sections' => array_map(fn (ReportSection $section): array => [
                'title' => $section->title,
                'columns' => array_map(fn (ReportColumn $column): array => [$column->label, $column->type->value, $column->width], $section->columns),
                'rows' => array_map(self::packRow(...), $section->rows),
                'footer' => $section->footer !== null ? self::packRow($section->footer) : null,
                'note' => $section->note,
                'text' => $section->text,
                'attachment' => $section->attachment,
                'keep' => $section->keep,
            ], $document->sections),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function unpack(array $data): ReportDocument
    {
        return new ReportDocument(
            type: null,
            title: $data['title'],
            meta: $data['meta'],
            sections: array_map(fn (array $section): ReportSection => new ReportSection(
                title: $section['title'],
                columns: array_map(fn (array $column): ReportColumn => new ReportColumn($column[0], ColumnType::from($column[1]), $column[2]), $section['columns']),
                rows: array_map(self::unpackRow(...), $section['rows']),
                footer: $section['footer'] !== null ? self::unpackRow($section['footer']) : null,
                note: $section['note'],
                text: $section['text'],
                attachment: $section['attachment'],
                keep: $section['keep'],
            ), $data['sections']),
            signatures: $data['signatures'],
            flowing: $data['flowing'],
        );
    }

    /**
     * @param  list<string|int|null|CarbonInterface|ReportCell>  $row
     * @return list<mixed>
     */
    private static function packRow(array $row): array
    {
        return array_map(fn (mixed $value): mixed => match (true) {
            $value instanceof ReportCell => ['value' => $value->value, 'background' => $value->background],
            $value instanceof CarbonInterface => ['date' => $value->toDateString()],
            default => $value,
        }, $row);
    }

    /**
     * @param  list<mixed>  $row
     * @return list<string|int|null|CarbonInterface|ReportCell>
     */
    private static function unpackRow(array $row): array
    {
        return array_map(fn (mixed $value): mixed => match (true) {
            is_array($value) && isset($value['date']) => CarbonImmutable::parse($value['date']),
            is_array($value) => new ReportCell($value['value'], $value['background']),
            default => $value,
        }, $row);
    }
}
