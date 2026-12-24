<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Enums\RiskImportColumn;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// FR-RR-05: template berisi daftar unit, kategori, dan Risk Owner yang sah bagi pengguna ini sebagai rujukan pengisian.
class BuildRiskImportTemplateAction
{
    public function execute(User $user): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        $data = $spreadsheet->getActiveSheet();
        $data->setTitle(self::dataSheetName());

        $units = OrgUnit::query()
            ->whereIn('id', $user->scopedOrgUnitIds())
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
        $categories = RiskCategory::query()->where('is_active', true)->with('parent')->orderBy('code')->get();
        $areas = ProcessArea::query()->where('is_active', true)->orderBy('name')->get();

        $this->fillDataSheet($data, max($units->count(), 1), max($categories->count(), 1), max($areas->count(), 1));
        $this->fillInstructions($spreadsheet->createSheet()->setTitle(__('risks.import.template.instructions_sheet')));

        $this->fillTable(
            $spreadsheet->createSheet()->setTitle(__('risks.import.template.units_sheet')),
            [__('risks.import.template.code'), __('risks.import.template.name')],
            $units->map(fn (OrgUnit $unit): array => [$unit->code, $unit->name])->all(),
        );

        $this->fillTable(
            $spreadsheet->createSheet()->setTitle(__('risks.import.template.categories_sheet')),
            [__('risks.import.template.code'), __('risks.import.template.name'), __('risks.import.template.parent')],
            $categories->map(fn (RiskCategory $category): array => [
                $category->code,
                $category->name,
                $category->parent ? $category->parent->code.' · '.$category->parent->name : '',
            ])->all(),
        );

        $this->fillTable(
            $spreadsheet->createSheet()->setTitle(__('risks.import.template.process_areas_sheet')),
            [__('risks.import.template.name'), __('risks.import.template.scope')],
            $areas->map(fn (ProcessArea $area): array => [$area->name, (string) $area->scope])->all(),
        );

        $owners = [];
        foreach ($units as $unit) {
            foreach (Risk::ownerCandidatesFor($unit) as $owner) {
                $owners[] = [$unit->code, $owner->username, $owner->name];
            }
        }
        $this->fillTable(
            $spreadsheet->createSheet()->setTitle(__('risks.import.template.owners_sheet')),
            [__('risks.import.template.unit_code'), __('risks.import.template.username'), __('risks.import.template.name')],
            $owners,
        );

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public static function dataSheetName(): string
    {
        return __('risks.import.template.data_sheet');
    }

    private function fillDataSheet(Worksheet $sheet, int $unitCount, int $categoryCount, int $areaCount): void
    {
        $maxRow = (int) config('rms.risk_import.max_rows') + 1;
        $widths = [14, 14, 26, 40, 40, 30, 40, 14, 40, 20, 18, 18, 16, 18, 14, 12, 14, 12, 50, 16, 18];

        foreach (RiskImportColumn::cases() as $index => $column) {
            $letter = $column->letter();
            $sheet->setCellValue($letter.'1', $column->label());
            $sheet->getColumnDimension($letter)->setWidth($widths[$index]);

            if ($column->isRequired()) {
                $sheet->getStyle($letter.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');
            }
        }

        $last = RiskImportColumn::last()->letter();
        $sheet->getStyle('A1:'.$last.'1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->getStyle('A2:'.$last.$maxRow)->getAlignment()->setWrapText(true)->setVertical('top');

        // Kode dibiarkan sebagai teks agar kode seperti "01" tidak berubah menjadi angka.
        foreach ([RiskImportColumn::UnitCode, RiskImportColumn::CategoryCode, RiskImportColumn::OwnerUsername, RiskImportColumn::SopCode, RiskImportColumn::SopReference] as $column) {
            $sheet->getStyle($column->letter().'2:'.$column->letter().$maxRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        $date = RiskImportColumn::IdentifiedAt->letter();
        $sheet->getStyle($date.'2:'.$date.$maxRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_DDMMYYYY);

        foreach ([RiskImportColumn::InherentLikelihood, RiskImportColumn::InherentImpact, RiskImportColumn::ResidualLikelihood, RiskImportColumn::ResidualImpact, RiskImportColumn::CauseTypes, RiskImportColumn::ControlDesigns, RiskImportColumn::ControlEffectiveness] as $column) {
            $sheet->getStyle($column->letter().'2:'.$column->letter().$maxRow)->getAlignment()->setHorizontal('center');
        }

        $this->listValidation($sheet, RiskImportColumn::UnitCode, $maxRow, __('risks.import.template.units_sheet'), $unitCount);
        $this->listValidation($sheet, RiskImportColumn::CategoryCode, $maxRow, __('risks.import.template.categories_sheet'), $categoryCount);
        $this->listValidation($sheet, RiskImportColumn::ProcessArea, $maxRow, __('risks.import.template.process_areas_sheet'), $areaCount);
        $this->publicHealthValidation($sheet, $maxRow);
    }

    private function listValidation(Worksheet $sheet, RiskImportColumn $column, int $maxRow, string $sourceSheet, int $count): void
    {
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setFormula1("'".str_replace("'", "''", $sourceSheet)."'!\$A\$2:\$A\$".($count + 1));

        $sheet->setDataValidation($column->letter().'2:'.$column->letter().$maxRow, $validation);
    }

    private function publicHealthValidation(Worksheet $sheet, int $maxRow): void
    {
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setFormula1('"'.__('reports.yes').','.__('reports.no').'"');
        $letter = RiskImportColumn::PublicHealth->letter();

        $sheet->setDataValidation($letter.'2:'.$letter.$maxRow, $validation);
    }

    private function fillInstructions(Worksheet $sheet): void
    {
        $replace = [':sheet' => self::dataSheetName(), ':max' => (string) config('rms.risk_import.max_rows')];

        foreach (array_values((array) __('risks.import.template.instructions')) as $index => $line) {
            $sheet->setCellValueExplicit('A'.($index + 1), strtr((string) $line, $replace), DataType::TYPE_STRING);
        }
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(110);
    }

    /**
     * @param  list<string>  $headers
     * @param  array<int, list<string>>  $rows
     */
    private function fillTable(Worksheet $sheet, array $headers, array $rows): void
    {
        $sheet->fromArray($headers, null, 'A1');
        foreach (array_values($rows) as $index => $row) {
            foreach ($row as $column => $value) {
                $sheet->setCellValueExplicit([$column + 1, $index + 2], $value, DataType::TYPE_STRING);
            }
        }

        $sheet->getStyle('A1:'.chr(ord('A') + count($headers) - 1).'1')->getFont()->setBold(true);
        foreach (range(0, count($headers) - 1) as $column) {
            $sheet->getColumnDimension(chr(ord('A') + $column))->setWidth($column === 0 ? 16 : 36);
        }
        $sheet->freezePane('A2');
    }
}
