<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Data\RiskMigrationDecision;
use App\Domain\Risks\Data\RiskMigrationProposal;
use App\Domain\Risks\Exceptions\InvalidRiskImportFileException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Throwable;

// Baris tanpa username pemeriksa dianggap belum diperiksa dan dilewati, bukan dianggap setuju.
class ReadRiskMigrationSheetAction
{
    /**
     * @param  list<RiskMigrationProposal>  $proposals
     * @return array{decisions: list<RiskMigrationDecision>, unreviewed: int, errors: list<string>}
     */
    public function execute(string $path, array $proposals): array
    {
        $categories = RiskCategory::query()->where('is_active', true)->get()->keyBy(fn (RiskCategory $category): string => mb_strtolower($category->code));
        $areas = ProcessArea::query()->where('is_active', true)->get()->keyBy(fn (ProcessArea $area): string => mb_strtolower($area->name));
        $byCode = [];
        foreach ($proposals as $proposal) {
            if ($proposal->legacyCategory) {
                $byCode[$proposal->risk->code] = $proposal->risk;
            }
        }

        $decisions = [];
        $errors = [];
        $unreviewed = 0;
        $seen = [];
        foreach ($this->rows($path) as $number => $row) {
            [$code, $oldCategory, $newCategory, $areaName, $reviewer] = [$row[0], $row[5], $row[9], $row[10], $row[11]];
            if ($code === '') {
                continue;
            }
            if ($reviewer === '') {
                $unreviewed++;

                continue;
            }

            $risk = $byCode[$code] ?? null;
            $category = $categories->get(mb_strtolower($newCategory));
            $area = $areas->get(mb_strtolower($areaName));
            $error = match (true) {
                isset($seen[$code]) => 'duplicate',
                $risk === null => 'unknown_risk',
                $risk->category->code.' · '.$risk->category->name !== $oldCategory => 'changed',
                $category === null => 'category',
                $area === null => 'area',
                mb_strtolower($reviewer) !== mb_strtolower($risk->owner->username) => 'reviewer',
                default => null,
            };
            $seen[$code] = true;

            if ($error !== null) {
                $errors[] = __('risks.migration.errors.'.$error, ['row' => $number, 'code' => $code, 'value' => match ($error) {
                    'category' => $newCategory,
                    'area' => $areaName,
                    'reviewer' => $reviewer,
                    default => '',
                }]);

                continue;
            }

            $decisions[] = new RiskMigrationDecision($risk->id, $category, $area, $risk->owner_id);
        }

        return ['decisions' => $decisions, 'unreviewed' => $unreviewed, 'errors' => $errors];
    }

    /**
     * @return array<int, list<string>>
     */
    private function rows(string $path): array
    {
        $reader = (new Xlsx())->setReadDataOnly(true)->setLoadSheetsOnly([__('risks.migration.sheet')]);

        try {
            $spreadsheet = $reader->load($path);
        } catch (Throwable) {
            throw new InvalidRiskImportFileException(__('risks.migration.errors.unreadable'));
        }

        try {
            $sheet = $spreadsheet->getSheetByName(__('risks.migration.sheet'));
            $headers = array_values((array) __('risks.migration.columns'));
            $rows = [];
            foreach ($sheet?->toArray(null, false, false) ?? [] as $index => $values) {
                $rows[$index + 1] = array_map(fn (mixed $value): string => trim((string) $value), array_pad(array_slice(array_values($values), 0, count($headers)), count($headers), ''));
            }
            if (($rows[1] ?? null) !== $headers) {
                throw new InvalidRiskImportFileException(__('risks.migration.errors.unreadable'));
            }
            unset($rows[1]);

            return $rows;
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }
}
