<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Enums\KriImportColumn;
use App\Domain\Kri\Exceptions\InvalidKriImportFileException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

// FR-KRI-03: membaca baris dari template; pemeriksaan isi tiap baris dilakukan KriImportValidator.
class ReadKriImportFileAction
{
    /**
     * @return list<array{row: int, values: array<string, string>}>
     */
    public function execute(string $path): array
    {
        // Nama file sementara unggahan tidak dapat dibuka lewat stream zip:// PhpSpreadsheet.
        $copy = tempnam(sys_get_temp_dir(), 'rms');
        if ($copy === false || ! copy($path, $copy)) {
            throw new InvalidKriImportFileException(__('kri.import.errors.unreadable'));
        }

        try {
            return $this->read($copy);
        } finally {
            @unlink($copy);
        }
    }

    /**
     * @return list<array{row: int, values: array<string, string>}>
     */
    private function read(string $path): array
    {
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);

        try {
            $sheetNames = $reader->listWorksheetNames($path);
            $sheetName = in_array(BuildKriImportTemplateAction::dataSheetName(), $sheetNames, true)
                ? BuildKriImportTemplateAction::dataSheetName()
                : ($sheetNames[0] ?? null);

            if ($sheetName === null) {
                throw new InvalidKriImportFileException(__('kri.import.errors.unreadable'));
            }

            // Template berisi satu baris per KRI risiko yang belum tentu diisi, jadi batas metadata diberi kelonggaran.
            foreach ($reader->listWorksheetInfo($path) as $info) {
                if ($info['worksheetName'] === $sheetName && $info['totalRows'] > ($this->maxRows() * 5) + 1) {
                    throw new InvalidKriImportFileException(__('kri.import.errors.too_many_rows', ['max' => $this->maxRows()]));
                }
            }

            $reader->setLoadSheetsOnly([$sheetName]);
            $sheet = $reader->load($path)->getSheetByNameOrThrow($sheetName);
        } catch (InvalidKriImportFileException $e) {
            throw $e;
        } catch (Throwable) {
            throw new InvalidKriImportFileException(__('kri.import.errors.unreadable'));
        }

        $this->ensureHeader($sheet);

        $rows = [];
        $highestRow = $sheet->getHighestDataRow();
        for ($row = 2; $row <= $highestRow; $row++) {
            $values = [];
            foreach (KriImportColumn::cases() as $column) {
                $values[$column->value] = $this->cellValue($sheet->getCell($column->letter().$row), $column);
            }

            // Baris template yang hanya berisi kode risiko dan kode KRI berarti tidak ada nilai yang dilaporkan.
            if ($values[KriImportColumn::PeriodDate->value].$values[KriImportColumn::Value->value].$values[KriImportColumn::Note->value] === '') {
                continue;
            }

            $rows[] = ['row' => $row, 'values' => $values];

            if (count($rows) > $this->maxRows()) {
                throw new InvalidKriImportFileException(__('kri.import.errors.too_many_rows', ['max' => $this->maxRows()]));
            }
        }

        if ($rows === []) {
            throw new InvalidKriImportFileException(__('kri.import.errors.empty'));
        }

        return $rows;
    }

    private function ensureHeader(Worksheet $sheet): void
    {
        foreach (KriImportColumn::cases() as $column) {
            $header = $this->normalize($this->cellValue($sheet->getCell($column->letter().'1'), $column));

            if ($header !== $this->normalize($column->label())) {
                throw new InvalidKriImportFileException(__('kri.import.errors.wrong_template'));
            }
        }
    }

    private function cellValue(Cell $cell, KriImportColumn $column): string
    {
        // Rumus tidak pernah dihitung ulang; yang dipakai nilai terakhir yang disimpan Excel.
        $value = $cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue();

        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }

        if ($column === KriImportColumn::PeriodDate && is_numeric($value)) {
            try {
                return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (Throwable) {
                return (string) $value;
            }
        }

        if (is_float($value)) {
            // Tanpa notasi ilmiah; nilai KRI disimpan dengan 4 desimal.
            $value = floor($value) === $value && abs($value) < PHP_INT_MAX
                ? (string) (int) $value
                : rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        }

        return is_scalar($value) && ! is_bool($value) ? trim((string) $value) : '';
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)) ?? '');
    }

    private function maxRows(): int
    {
        return (int) config('rms.kri_import.max_rows');
    }
}
