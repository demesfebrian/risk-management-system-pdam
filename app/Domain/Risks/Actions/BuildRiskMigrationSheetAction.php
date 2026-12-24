<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Data\RiskMigrationProposal;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Lembar periksa: pemilik risiko memastikan kategori dan area proses, lalu menulis username-nya.
class BuildRiskMigrationSheetAction
{
    private const array WIDTHS = [18, 40, 28, 20, 14, 32, 45, 16, 34, 18, 28, 20, 40];

    /**
     * @param  list<RiskMigrationProposal>  $proposals
     */
    public function execute(array $proposals): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet()->setTitle(__('risks.migration.sheet'));
        $sheet->fromArray(array_values((array) __('risks.migration.columns')), null, 'A1');

        $row = 1;
        foreach ($proposals as $proposal) {
            if (! $proposal->legacyCategory) {
                continue;
            }
            $row++;
            $risk = $proposal->risk;
            $suggested = $proposal->suggested();
            $values = [
                $risk->code,
                $risk->title,
                $risk->orgUnit->code.' · '.$risk->orgUnit->name,
                $risk->owner->username,
                $risk->status->label(),
                $risk->category->code.' · '.$risk->category->name,
                (string) $risk->causes->first()?->description,
                __($suggested !== null ? 'risks.migration.by_system' : 'risks.migration.by_person'),
                $proposal->categories === []
                    ? __('risks.migration.unknown')
                    : implode(__('risks.migration.or'), array_map(fn (RiskCategory $category): string => $category->code.' · '.$category->name, $proposal->categories)),
                (string) $suggested?->code,
                (string) $proposal->area?->name,
                '',
                $proposal->hasAcceptance ? __('risks.migration.acceptance_note') : '',
            ];
            // Teks eksplisit agar judul seperti "=..." tidak dijalankan sebagai rumus.
            foreach ($values as $index => $value) {
                $sheet->setCellValueExplicit([$index + 1, $row], $value, DataType::TYPE_STRING);
            }
        }

        $last = max($row, 2);
        $sheet->getStyle('A1:M1')->getFont()->setBold(true);
        $sheet->getStyle('J1:L'.$last)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');
        $sheet->getStyle('A1:M'.$last)->getAlignment()->setWrapText(true)->setVertical('top');
        foreach (self::WIDTHS as $index => $width) {
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth($width);
        }
        $sheet->freezePane('C2');

        $categories = RiskCategory::query()->where('is_active', true)->orderBy('code')->get()->map(fn (RiskCategory $category): array => [$category->code, $category->name.': '.$category->description])->all();
        $areas = ProcessArea::query()->where('is_active', true)->orderBy('name')->get()->map(fn (ProcessArea $area): array => [$area->name, (string) $area->scope])->all();
        $this->choices($spreadsheet, $sheet, 'J', $last, __('risks.import.template.categories_sheet'), array_values($categories));
        $this->choices($spreadsheet, $sheet, 'K', $last, __('risks.import.template.process_areas_sheet'), array_values($areas));

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * @param  list<array{string, string}>  $rows
     */
    private function choices(Spreadsheet $spreadsheet, Worksheet $sheet, string $column, int $last, string $title, array $rows): void
    {
        $list = $spreadsheet->createSheet()->setTitle($title);
        foreach ($rows as $index => [$value, $description]) {
            $list->setCellValueExplicit('A'.($index + 1), $value, DataType::TYPE_STRING);
            $list->setCellValueExplicit('B'.($index + 1), $description, DataType::TYPE_STRING);
        }
        $list->getColumnDimension('A')->setWidth(28);
        $list->getColumnDimension('B')->setWidth(100);

        $validation = (new DataValidation())->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setFormula1("'".str_replace("'", "''", $title)."'!\$A\$1:\$A\$".max(count($rows), 1));
        $sheet->setDataValidation($column.'2:'.$column.$last, $validation);
    }
}
