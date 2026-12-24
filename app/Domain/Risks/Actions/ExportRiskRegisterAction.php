<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\Assessments\Enums\AssessmentStatus;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Assessments\Models\RiskControl;
use App\Domain\Risks\Data\RiskFilters;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskCause;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// FR-RR-07: ekspor mengikuti filter yang sedang dipakai dan pembatasan data per unit (FR-UM-06).
class ExportRiskRegisterAction
{
    private const DATE_COLUMN = 'K';

    public function execute(User $user, RiskFilters $filters): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('risks.export.sheet'));

        $headers = [
            __('risks.export.number'),
            __('risks.fields.code'),
            __('risks.fields.title'),
            __('risks.fields.description'),
            __('risks.fields.unit'),
            __('risks.fields.category'),
            __('risks.export.subcategory'),
            __('risks.fields.objective'),
            __('risks.fields.causes'),
            __('risks.fields.impacts'),
            __('risks.fields.identified_at'),
            __('risks.fields.owner'),
            __('risks.fields.status'),
            __('risks.fields.created_by'),
            __('risks.fields.sop_code'),
            __('risks.fields.sop_reference'),
            __('risks.fields.process_area'),
            __('risks.import.columns.cause_types'),
            __('risks.import.columns.public_health'),
            __('risks.import.columns.controls'),
            __('risks.import.columns.control_designs'),
            __('risks.import.columns.control_effectiveness'),
            __('risks.export.controls_period'),
        ];
        $sheet->fromArray($headers, null, 'A1');
        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));

        $row = 1;
        Risk::query()
            ->visibleTo($user)
            ->filtered($filters)
            ->with(['orgUnit', 'category.parent', 'owner', 'creator', 'causes', 'impacts', 'processArea', 'contextObjective', 'assessments' => fn (HasMany $query) => $query->where('status', '!=', AssessmentStatus::Rejected)->with(['period', 'controls'])])
            ->orderByDesc('identified_at')
            ->orderByDesc('id')
            ->lazy(200)
            ->each(function (Risk $risk) use ($sheet, &$row): void {
                $row++;
                $parent = $risk->category->parent;

                $sheet->setCellValue('A'.$row, $row - 1);
                $this->text($sheet, 'B'.$row, $risk->code);
                $this->text($sheet, 'C'.$row, $risk->title);
                $this->text($sheet, 'D'.$row, $risk->description);
                $this->text($sheet, 'E'.$row, $risk->orgUnit->code.' · '.$risk->orgUnit->name);
                $this->text($sheet, 'F'.$row, $parent ? $parent->code.' · '.$parent->name : $risk->category->code.' · '.$risk->category->name);
                $this->text($sheet, 'G'.$row, $parent ? $risk->category->code.' · '.$risk->category->name : null);
                $this->text($sheet, 'H'.$row, $risk->objectiveText());
                $this->text($sheet, 'I'.$row, $risk->causes->pluck('description')->implode("\n"));
                $this->text($sheet, 'J'.$row, $risk->impacts->pluck('description')->implode("\n"));
                $sheet->setCellValue(self::DATE_COLUMN.$row, Date::PHPToExcel($risk->identified_at));
                $this->text($sheet, 'L'.$row, $risk->owner->name);
                $this->text($sheet, 'M'.$row, $risk->status->label());
                $this->text($sheet, 'N'.$row, $risk->creator->name);
                $this->text($sheet, 'O'.$row, $risk->sop_code);
                $this->text($sheet, 'P'.$row, $risk->sop_reference);
                $this->text($sheet, 'Q'.$row, $risk->processArea?->name);
                $this->text($sheet, 'R'.$row, $risk->causes->map(fn (RiskCause $cause): string => $cause->controllability ?? '-')->implode("\n"));
                $this->text($sheet, 'S'.$row, $risk->public_health ? __('reports.yes') : __('reports.no'));

                /** @var ?RiskAssessment $latest */
                $latest = $risk->assessments->sortBy(fn (RiskAssessment $assessment): string => $assessment->period->start_date->toDateString())->last();
                if ($latest !== null && $latest->controls->isNotEmpty()) {
                    $this->text($sheet, 'T'.$row, $latest->controls->pluck('name')->implode("\n"));
                    $this->text($sheet, 'U'.$row, $latest->controls->map(fn (RiskControl $control): string => $control->design->value ?? '-')->implode("\n"));
                    $this->text($sheet, 'V'.$row, $latest->controls->map(fn (RiskControl $control): string => $control->effectiveness->label())->implode("\n"));
                    $this->text($sheet, 'W'.$row, $latest->period->name);
                }
            });

        $sheet->getStyle('A1:'.$lastColumn.'1')->getFont()->setBold(true);
        $sheet->freezePane('C2');
        $sheet->setAutoFilter('A1:'.$lastColumn.$row);
        $sheet->getStyle(self::DATE_COLUMN.'2:'.self::DATE_COLUMN.max($row, 2))
            ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_DDMMYYYY);
        $sheet->getStyle('A1:'.$lastColumn.$row)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle('C2:J'.max($row, 2))->getAlignment()->setWrapText(true);
        $sheet->getStyle('R2:V'.max($row, 2))->getAlignment()->setWrapText(true);

        foreach (['A' => 5, 'B' => 18, 'C' => 40, 'D' => 40, 'E' => 28, 'F' => 28, 'G' => 32, 'H' => 30, 'I' => 40, 'J' => 40, 'K' => 14, 'L' => 24, 'M' => 12, 'N' => 24, 'O' => 16, 'P' => 18, 'Q' => 26, 'R' => 14, 'S' => 18, 'T' => 50, 'U' => 16, 'V' => 22, 'W' => 22] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        return $spreadsheet;
    }

    // Teks selalu ditulis sebagai string agar isian seperti "=HYPERLINK(...)" tidak dieksekusi sebagai rumus.
    private function text(Worksheet $sheet, string $cell, ?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }
}
