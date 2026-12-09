<?php

declare(strict_types=1);

namespace App\Domain\Kri\Actions;

use App\Domain\Kri\Enums\KriImportColumn;
use App\Domain\Kri\Models\RiskKri;
use App\Domain\Kri\Support\ImportableRiskKris;
use App\Domain\Kri\Support\KriNumber;
use App\Domain\Users\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// FR-KRI-03: sheet data sudah berisi satu baris per KRI risiko yang boleh diisi pengguna, tinggal dilengkapi tanggal dan nilai.
class BuildKriImportTemplateAction
{
    public function execute(User $user): Spreadsheet
    {
        $riskKris = ImportableRiskKris::for($user);

        $spreadsheet = new Spreadsheet();
        $data = $spreadsheet->getActiveSheet();
        $data->setTitle(self::dataSheetName());
        $this->fillDataSheet($data, $riskKris->all());

        $this->fillInstructions($spreadsheet->createSheet()->setTitle(__('kri.import.template.instructions_sheet')));
        $this->fillReference($spreadsheet->createSheet()->setTitle(__('kri.import.template.reference_sheet')), $riskKris->all());

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public static function dataSheetName(): string
    {
        return __('kri.import.template.data_sheet');
    }

    /**
     * @param  array<int, RiskKri>  $riskKris
     */
    private function fillDataSheet(Worksheet $sheet, array $riskKris): void
    {
        $maxRow = max((int) config('rms.kri_import.max_rows'), count($riskKris)) + 1;
        $widths = [18, 14, 18, 16, 50];

        foreach (KriImportColumn::cases() as $index => $column) {
            $letter = $column->letter();
            $sheet->setCellValue($letter.'1', $column->label());
            $sheet->getColumnDimension($letter)->setWidth($widths[$index]);

            if ($column->isRequired()) {
                $sheet->getStyle($letter.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');
            }
        }

        $last = KriImportColumn::last()->letter();
        $sheet->getStyle('A1:'.$last.'1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        // Kode dibiarkan sebagai teks agar kode seperti "01" tidak berubah menjadi angka.
        foreach ([KriImportColumn::RiskCode, KriImportColumn::KriCode, KriImportColumn::Note] as $column) {
            $sheet->getStyle($column->letter().'2:'.$column->letter().$maxRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        $date = KriImportColumn::PeriodDate->letter();
        $sheet->getStyle($date.'2:'.$date.$maxRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_DDMMYYYY);

        foreach (array_values($riskKris) as $index => $riskKri) {
            $sheet->setCellValueExplicit(KriImportColumn::RiskCode->letter().($index + 2), $riskKri->risk->code, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit(KriImportColumn::KriCode->letter().($index + 2), $riskKri->kri->code, DataType::TYPE_STRING);
        }
    }

    private function fillInstructions(Worksheet $sheet): void
    {
        $replace = [':sheet' => self::dataSheetName(), ':reference' => __('kri.import.template.reference_sheet'), ':max' => (string) config('rms.kri_import.max_rows')];

        foreach (array_values((array) __('kri.import.template.instructions')) as $index => $line) {
            $sheet->setCellValueExplicit('A'.($index + 1), strtr((string) $line, $replace), DataType::TYPE_STRING);
        }
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(110);
    }

    /**
     * @param  array<int, RiskKri>  $riskKris
     */
    private function fillReference(Worksheet $sheet, array $riskKris): void
    {
        $headers = (array) __('kri.import.template.reference_headers');
        $sheet->fromArray(array_values($headers), null, 'A1');

        foreach (array_values($riskKris) as $index => $riskKri) {
            $kri = $riskKri->kri;
            $row = [
                $riskKri->risk->code,
                $riskKri->risk->title,
                $kri->code,
                $kri->name,
                $kri->unit,
                $kri->frequency->label(),
                $kri->direction->label(),
                $riskKri->yellow_threshold !== null ? KriNumber::forInput($riskKri->yellow_threshold) : '',
                $riskKri->red_threshold !== null ? KriNumber::forInput($riskKri->red_threshold) : '',
                $riskKri->latestValue !== null ? $kri->frequency->periodLabel($riskKri->latestValue->period_start) : '',
            ];

            foreach ($row as $column => $value) {
                $sheet->setCellValueExplicit([$column + 1, $index + 2], (string) $value, DataType::TYPE_STRING);
            }
        }

        $widths = [18, 40, 12, 36, 10, 14, 20, 12, 12, 18];
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimensionByColumn($column + 1)->setWidth($width);
        }
        $sheet->getStyle([1, 1, count($widths), 1])->getFont()->setBold(true);
        $sheet->freezePane('A2');
    }
}
