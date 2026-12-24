<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\Risks\Enums\RiskImportColumn;
use App\Domain\Risks\Exceptions\InvalidRiskImportFileException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

// FR-RR-05: membaca baris dari template; pemeriksaan isi tiap baris dilakukan RiskImportValidator.
class ReadRiskImportFileAction
{
    /**
     * @return list<array{row: int, values: array<string, string>}>
     */
    public function execute(string $path): array
    {
        // Nama file sementara unggahan tidak dapat dibuka lewat stream zip:// PhpSpreadsheet,
        // jadi file disalin ke nama sementara yang polos sebelum dibaca.
        $copy = tempnam(sys_get_temp_dir(), 'rms');
        if ($copy === false || ! copy($path, $copy)) {
            throw new InvalidRiskImportFileException(__('risks.import.errors.unreadable'));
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
            $sheetName = in_array(BuildRiskImportTemplateAction::dataSheetName(), $sheetNames, true)
                ? BuildRiskImportTemplateAction::dataSheetName()
                : ($sheetNames[0] ?? null);

            if ($sheetName === null) {
                throw new InvalidRiskImportFileException(__('risks.import.errors.unreadable'));
            }

            // Jumlah baris diperiksa dari metadata sebelum sheet dimuat agar file raksasa tidak menghabiskan memori.
            foreach ($reader->listWorksheetInfo($path) as $info) {
                if ($info['worksheetName'] === $sheetName && $info['totalRows'] > $this->maxRows() + 1 + 50) {
                    throw new InvalidRiskImportFileException(__('risks.import.errors.too_many_rows', ['max' => $this->maxRows()]));
                }
            }

            $reader->setLoadSheetsOnly([$sheetName]);
            $spreadsheet = $reader->load($path);
        } catch (InvalidRiskImportFileException $e) {
            throw $e;
        } catch (Throwable) {
            throw new InvalidRiskImportFileException(__('risks.import.errors.unreadable'));
        }

        try {
            return $this->rows($spreadsheet->getSheetByNameOrThrow($sheetName));
        } finally {
            // Sel dan lembar saling merujuk, jadi memorinya tidak lepas sendiri di worker yang berjalan lama.
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * @return list<array{row: int, values: array<string, string>}>
     */
    private function rows(Worksheet $sheet): array
    {
        $this->ensureHeader($sheet);

        $rows = [];
        $highestRow = $sheet->getHighestDataRow();
        for ($row = 2; $row <= $highestRow; $row++) {
            $values = [];
            foreach (RiskImportColumn::cases() as $column) {
                $values[$column->value] = $this->cellValue($sheet->getCell($column->letter().$row), $column);
            }

            if (implode('', $values) === '') {
                continue;
            }

            $rows[] = ['row' => $row, 'values' => $values];

            if (count($rows) > $this->maxRows()) {
                throw new InvalidRiskImportFileException(__('risks.import.errors.too_many_rows', ['max' => $this->maxRows()]));
            }
        }

        if ($rows === []) {
            throw new InvalidRiskImportFileException(__('risks.import.errors.empty'));
        }

        return $rows;
    }

    private function ensureHeader(Worksheet $sheet): void
    {
        if ($this->headerMatches($sheet, RiskImportColumn::cases())) {
            return;
        }

        throw new InvalidRiskImportFileException($this->headerMatches($sheet, RiskImportColumn::legacyLayout())
            ? __('risks.import.errors.old_template')
            : __('risks.import.errors.wrong_template'));
    }

    /**
     * @param  list<RiskImportColumn>  $columns
     */
    private function headerMatches(Worksheet $sheet, array $columns): bool
    {
        foreach ($columns as $index => $column) {
            $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($index + 1).'1');

            if ($this->normalize($this->cellValue($cell, $column)) !== $this->normalize($column->label())) {
                return false;
            }
        }

        return true;
    }

    private function cellValue(Cell $cell, RiskImportColumn $column): string
    {
        // Rumus tidak pernah dihitung ulang; yang dipakai nilai terakhir yang disimpan Excel.
        $value = $cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue();

        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }

        if ($column === RiskImportColumn::IdentifiedAt && is_numeric($value)) {
            try {
                return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (Throwable) {
                return (string) $value;
            }
        }

        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }

        return is_scalar($value) && ! is_bool($value) ? trim((string) $value) : '';
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)) ?? '');
    }

    private function maxRows(): int
    {
        return (int) config('rms.risk_import.max_rows');
    }
}
