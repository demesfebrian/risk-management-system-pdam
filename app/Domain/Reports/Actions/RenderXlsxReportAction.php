<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\MasterData\Support\Branding;
use App\Domain\Reports\Data\ReportCell;
use App\Domain\Reports\Data\ReportColumn;
use App\Domain\Reports\Data\ReportDocument;
use App\Domain\Reports\Data\ReportSection;
use App\Domain\Reports\Enums\ColumnType;
use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Satu sheet keterangan lalu satu sheet per bagian, dengan baris judul kolom di baris pertama agar mudah difilter.
class RenderXlsxReportAction
{
    private const array NUMBER_FORMATS = [
        'integer' => '#,##0',
        'decimal' => '#,##0.####',
        'money' => '#,##0.00',
    ];

    public function execute(ReportDocument $document): string
    {
        $organization = Branding::current()->name;
        $spreadsheet = new Spreadsheet();
        $info = $spreadsheet->getActiveSheet();
        $info->setTitle($this->sheetTitle(__('reports.xlsx.info'), []));
        $this->text($info, 'A1', $organization);
        $this->text($info, 'A2', $document->title);
        $info->getStyle('A1:A2')->getFont()->setBold(true);
        $info->getStyle('A2')->getFont()->setSize(14);

        if ($document->banner !== null) {
            $this->text($info, 'A3', $document->banner);
        }

        $row = 4;
        foreach ($document->meta as $meta) {
            $this->text($info, 'A'.$row, $meta['label']);
            $this->text($info, 'B'.$row, $meta['value']);
            $row++;
        }
        foreach ($document->signatures as $signature) {
            $row++;
            $this->text($info, 'A'.$row, $signature);
        }
        $info->getColumnDimension('A')->setWidth(24);
        $info->getColumnDimension('B')->setWidth(60);

        $titles = [$info->getTitle()];
        foreach ($document->sections as $section) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($titles[] = $this->sheetTitle($section->title, $titles));
            $this->section($sheet, $section);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $file = (string) tempnam(sys_get_temp_dir(), 'rms-report-');

        try {
            (new Xlsx($spreadsheet))->save($file);

            return (string) file_get_contents($file);
        } finally {
            $spreadsheet->disconnectWorksheets();
            @unlink($file);
        }
    }

    private function section(Worksheet $sheet, ReportSection $section): void
    {
        if ($section->text !== null) {
            $this->text($sheet, 'A1', $section->title);
            $this->text($sheet, 'A2', $section->text);
            $sheet->getStyle('A1')->getFont()->setBold(true);
            $sheet->getStyle('A2')->getAlignment()->setWrapText(true)->setVertical('top');
            $sheet->getColumnDimension('A')->setWidth(110);

            return;
        }

        $lastColumn = Coordinate::stringFromColumnIndex(max(1, count($section->columns)));

        foreach ($section->columns as $index => $column) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $this->text($sheet, $letter.'1', $column->label);
            $sheet->getColumnDimension($letter)->setWidth($column->width);
        }
        $header = $sheet->getStyle('A1:'.$lastColumn.'1');
        $header->getFont()->setBold(true);
        $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
        $header->getAlignment()->setWrapText(true);
        $sheet->freezePane('A2');

        $row = 1;
        foreach ($section->rows as $values) {
            $row++;
            $this->row($sheet, $row, $section->columns, $values);
        }

        if ($row > 1) {
            $sheet->setAutoFilter('A1:'.$lastColumn.$row);
        }

        if ($section->footer !== null) {
            $row++;
            $this->row($sheet, $row, $section->columns, $section->footer);
            $sheet->getStyle('A'.$row.':'.$lastColumn.$row)->getFont()->setBold(true);
        }

        if ($section->rows === []) {
            $row++;
            $this->text($sheet, 'A'.$row, __('reports.empty'));
        }

        if ($section->note !== null) {
            $row += 2;
            $this->text($sheet, 'A'.$row, $section->note);
            $sheet->getStyle('A'.$row)->getFont()->setItalic(true);
        }
    }

    /**
     * @param  list<ReportColumn>  $columns
     * @param  list<string|int|null|CarbonInterface|ReportCell>  $values
     */
    private function row(Worksheet $sheet, int $row, array $columns, array $values): void
    {
        foreach ($values as $index => $value) {
            $type = $columns[$index]->type ?? ColumnType::Text;
            $coordinate = Coordinate::stringFromColumnIndex($index + 1).$row;

            if ($value instanceof ReportCell) {
                $style = $sheet->getStyle($coordinate);
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(ltrim($value->background, '#'));
                $style->getFont()->getColor()->setRGB(ltrim($value->textColor, '#'));
                $value = $value->value;
            }

            if ($value === null || $value === '') {
                continue;
            }

            if ($value instanceof CarbonInterface) {
                $sheet->setCellValueExplicit($coordinate, Date::dateTimeToExcel($value), DataType::TYPE_NUMERIC);
                $sheet->getStyle($coordinate)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            } elseif ($type->isNumeric() && is_numeric($value)) {
                $sheet->setCellValueExplicit($coordinate, $type === ColumnType::Integer ? (int) $value : (float) $value, DataType::TYPE_NUMERIC);
                $sheet->getStyle($coordinate)->getNumberFormat()->setFormatCode(self::NUMBER_FORMATS[$type->value]);
            } else {
                $this->text($sheet, $coordinate, (string) $value);
                if (str_contains((string) $value, "\n")) {
                    $sheet->getStyle($coordinate)->getAlignment()->setWrapText(true)->setVertical('top');
                }
            }
        }
    }

    // Selalu sebagai string agar isian yang diawali '=' tidak dijalankan sebagai rumus.
    private function text(Worksheet $sheet, string $coordinate, string $value): void
    {
        $sheet->setCellValueExplicit($coordinate, $value, DataType::TYPE_STRING);
    }

    /**
     * @param  list<string>  $used
     */
    private function sheetTitle(string $title, array $used): string
    {
        $base = mb_substr(trim((string) preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $title)), 0, 28);
        $candidate = $base;

        for ($i = 2; in_array(mb_strtolower($candidate), array_map('mb_strtolower', $used), true); $i++) {
            $candidate = $base.' '.$i;
        }

        return $candidate;
    }
}
