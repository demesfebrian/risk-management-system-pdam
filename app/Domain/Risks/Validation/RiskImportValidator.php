<?php

declare(strict_types=1);

namespace App\Domain\Risks\Validation;

use App\Domain\Assessments\Enums\ControlDesign;
use App\Domain\Assessments\Enums\ControlEffectiveness;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Data\RiskData;
use App\Domain\Risks\Data\RiskImportAssessment;
use App\Domain\Risks\Data\RiskImportError;
use App\Domain\Risks\Data\RiskImportResult;
use App\Domain\Risks\Enums\RiskImportColumn;
use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskCause;
use App\Domain\Users\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

// FR-RR-05: aturan yang sama dengan form input risiko (RiskForm::rules), diterapkan per baris file impor.
class RiskImportValidator
{
    private const array MAX_LENGTH = [
        'title' => 255,
        'description' => 5000,
        'objective' => 2000,
        'factor' => 1000,
        'sop_code' => 50,
        'sop_reference' => 100,
        'control' => 255,
    ];

    // Singkatan pada Formulir D.3 Buku Pedoman.
    private const array EFFECTIVENESS = [
        'E' => ControlEffectiveness::Effective,
        'KE' => ControlEffectiveness::PartiallyEffective,
        'TE' => ControlEffectiveness::Ineffective,
    ];

    /** @var array<string, OrgUnit> */
    private array $units = [];

    /** @var array<string, RiskCategory> */
    private array $categories = [];

    /** @var array<string, ProcessArea> */
    private array $areas = [];

    /** @var array<int, Collection<int, User>> */
    private array $owners = [];

    /** @var list<RiskImportError> */
    private array $errors = [];

    private ?RiskMatrix $matrix = null;

    private ?RiskPeriod $period = null;

    /**
     * @param  list<array{row: int, values: array<string, string>}>  $rows
     */
    public function validate(User $user, array $rows, ?RiskPeriod $period = null): RiskImportResult
    {
        $this->errors = [];
        $this->period = $period;
        $this->matrix = RiskMatrix::active();
        $this->units = OrgUnit::query()
            ->whereIn('id', $user->scopedOrgUnitIds())
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (OrgUnit $unit): string => mb_strtoupper($unit->code))
            ->all();
        $this->categories = RiskCategory::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (RiskCategory $category): string => mb_strtoupper($category->code))
            ->all();

        $this->areas = ProcessArea::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (ProcessArea $area): string => mb_strtolower($area->name))
            ->all();

        $valid = [];
        foreach ($rows as $row) {
            $validated = $this->validateRow($row['row'], $row['values']);
            if ($validated !== null) {
                $valid[] = ['row' => $row['row'], ...$validated];
            }
        }

        return new RiskImportResult($valid, $this->errors);
    }

    /**
     * @param  array<string, string>  $values
     * @return ?array{data: RiskData, assessment: ?RiskImportAssessment}
     */
    private function validateRow(int $row, array $values): ?array
    {
        $errorCount = count($this->errors);
        $value = fn (RiskImportColumn $column): string => $values[$column->value] ?? '';

        foreach (RiskImportColumn::cases() as $column) {
            if ($column->isRequired() && $value($column) === '') {
                $this->fail($row, $column, __('risks.import.errors.required'));
            }
        }

        $unit = null;
        if ($value(RiskImportColumn::UnitCode) !== '') {
            $unit = $this->units[mb_strtoupper($value(RiskImportColumn::UnitCode))] ?? null;
            if ($unit === null) {
                $this->fail($row, RiskImportColumn::UnitCode, __('risks.import.errors.unknown_unit', ['code' => $value(RiskImportColumn::UnitCode)]));
            }
        }

        $category = null;
        if ($value(RiskImportColumn::CategoryCode) !== '') {
            $category = $this->categories[mb_strtoupper($value(RiskImportColumn::CategoryCode))] ?? null;
            if ($category === null) {
                $this->fail($row, RiskImportColumn::CategoryCode, __('risks.import.errors.unknown_category', ['code' => $value(RiskImportColumn::CategoryCode)]));
            }
        }

        $area = null;
        if ($value(RiskImportColumn::ProcessArea) !== '') {
            $area = $this->areas[mb_strtolower($value(RiskImportColumn::ProcessArea))] ?? null;
            if ($area === null) {
                $this->fail($row, RiskImportColumn::ProcessArea, __('risks.import.errors.unknown_process_area', ['name' => $value(RiskImportColumn::ProcessArea)]));
            }
        }

        $owner = null;
        if ($unit !== null && $value(RiskImportColumn::OwnerUsername) !== '') {
            $username = mb_strtolower($value(RiskImportColumn::OwnerUsername));
            $owner = $this->ownerCandidates($unit)->first(fn (User $candidate): bool => mb_strtolower($candidate->username) === $username);
            if ($owner === null) {
                $this->fail($row, RiskImportColumn::OwnerUsername, __('risks.import.errors.invalid_owner', [
                    'username' => $value(RiskImportColumn::OwnerUsername),
                    'unit' => $unit->code,
                ]));
            }
        }

        $identifiedAt = null;
        if ($value(RiskImportColumn::IdentifiedAt) !== '') {
            $identifiedAt = $this->parseDate($value(RiskImportColumn::IdentifiedAt));
            if ($identifiedAt === null) {
                $this->fail($row, RiskImportColumn::IdentifiedAt, __('risks.import.errors.invalid_date'));
            } elseif ($identifiedAt->toDateString() > now(config('app.display_timezone'))->toDateString()) {
                $this->fail($row, RiskImportColumn::IdentifiedAt, __('risks.import.errors.future_date'));
            }
        }

        $this->checkLength($row, RiskImportColumn::Title, $value(RiskImportColumn::Title), self::MAX_LENGTH['title']);
        $this->checkLength($row, RiskImportColumn::Description, $value(RiskImportColumn::Description), self::MAX_LENGTH['description']);
        $this->checkLength($row, RiskImportColumn::Objective, $value(RiskImportColumn::Objective), self::MAX_LENGTH['objective']);
        $causes = $this->factors($row, RiskImportColumn::Causes, $value(RiskImportColumn::Causes));
        $causeTypes = $this->codes($row, RiskImportColumn::CauseTypes, $value(RiskImportColumn::CauseTypes), count($causes), RiskCause::CONTROLLABILITY);
        $publicHealth = $this->yesNo($row, RiskImportColumn::PublicHealth, $value(RiskImportColumn::PublicHealth));
        $impacts = $this->factors($row, RiskImportColumn::Impacts, $value(RiskImportColumn::Impacts));
        $this->checkLength($row, RiskImportColumn::SopCode, $value(RiskImportColumn::SopCode), self::MAX_LENGTH['sop_code']);
        $this->checkLength($row, RiskImportColumn::SopReference, $value(RiskImportColumn::SopReference), self::MAX_LENGTH['sop_reference']);
        $assessment = $this->assessment($row, $value);

        if (count($this->errors) > $errorCount || $unit === null || $category === null || $area === null || $owner === null || $identifiedAt === null) {
            return null;
        }

        $data = new RiskData(
            title: $value(RiskImportColumn::Title),
            description: $value(RiskImportColumn::Description) !== '' ? $value(RiskImportColumn::Description) : null,
            orgUnitId: $unit->id,
            categoryId: $category->id,
            objective: $value(RiskImportColumn::Objective) !== '' ? $value(RiskImportColumn::Objective) : null,
            ownerId: $owner->id,
            identifiedAt: $identifiedAt,
            causes: $causes,
            impacts: $impacts,
            sopCode: $value(RiskImportColumn::SopCode) !== '' ? $value(RiskImportColumn::SopCode) : null,
            sopReference: $value(RiskImportColumn::SopReference) !== '' ? $value(RiskImportColumn::SopReference) : null,
            processAreaId: $area->id,
            causeTypes: $causeTypes,
            publicHealth: $publicHealth,
        );

        return ['data' => $data, 'assessment' => $assessment];
    }

    /**
     * Satu penyebab atau dampak per baris dalam sel; penanda daftar seperti "-" atau "1." dibuang.
     *
     * @return list<string>
     */
    private function factors(int $row, RiskImportColumn $column, string $value, int $maxItems = Risk::MAX_FACTORS, int $maxLength = self::MAX_LENGTH['factor']): array
    {
        $items = [];
        foreach (preg_split('/\R/u', $value) ?: [] as $line) {
            $line = trim(preg_replace('/^\s*(?:[-*\x{2022}]|\d{1,2}[.)])\s+/u', '', $line) ?? '');
            if ($line !== '') {
                $items[] = $line;
            }
        }

        if (count($items) > $maxItems) {
            $this->fail($row, $column, __('risks.import.errors.too_many_factors', ['max' => $maxItems]));
        }

        foreach ($items as $item) {
            if (mb_strlen($item) > $maxLength) {
                $this->fail($row, $column, __('risks.import.errors.too_long', ['max' => $maxLength]));
                break;
            }
        }

        return $items;
    }

    /**
     * Skor awal dan pengendalian bersifat opsional; bila skor inheren diisi, penilaian Draft dibuat pada periode yang dipilih.
     *
     * @param  callable(RiskImportColumn): string  $value
     */
    private function assessment(int $row, callable $value): ?RiskImportAssessment
    {
        $errorCount = count($this->errors);
        $inherent = [$this->score($row, RiskImportColumn::InherentLikelihood, $value(RiskImportColumn::InherentLikelihood), $this->matrix?->likelihood_size), $this->score($row, RiskImportColumn::InherentImpact, $value(RiskImportColumn::InherentImpact), $this->matrix?->impact_size)];
        $residual = [$this->score($row, RiskImportColumn::ResidualLikelihood, $value(RiskImportColumn::ResidualLikelihood), $this->matrix?->likelihood_size), $this->score($row, RiskImportColumn::ResidualImpact, $value(RiskImportColumn::ResidualImpact), $this->matrix?->impact_size)];
        $controls = $this->factors($row, RiskImportColumn::Controls, $value(RiskImportColumn::Controls), RiskAssessment::MAX_CONTROLS, self::MAX_LENGTH['control']);

        $ratedControls = $this->ratedControls($row, $controls, $value);

        $hasInherent = $inherent[0] !== null || $inherent[1] !== null;
        $hasResidual = $residual[0] !== null || $residual[1] !== null;

        if ($hasInherent && ($inherent[0] === null || $inherent[1] === null) && count($this->errors) === $errorCount) {
            $this->fail($row, $inherent[0] === null ? RiskImportColumn::InherentLikelihood : RiskImportColumn::InherentImpact, __('risks.import.errors.pair_required'));
        }
        if ($hasResidual && ($residual[0] === null || $residual[1] === null) && count($this->errors) === $errorCount) {
            $this->fail($row, $residual[0] === null ? RiskImportColumn::ResidualLikelihood : RiskImportColumn::ResidualImpact, __('risks.import.errors.pair_required'));
        }
        if (! $hasInherent && ($hasResidual || $controls !== [])) {
            $this->fail($row, RiskImportColumn::InherentLikelihood, __('risks.import.errors.inherent_required'));
        }
        if (! $hasInherent) {
            return null;
        }
        if ($this->period === null) {
            $this->fail($row, RiskImportColumn::InherentLikelihood, __('risks.import.errors.period_required'));
        }
        if ($this->matrix === null) {
            $this->fail($row, RiskImportColumn::InherentLikelihood, __('risks.import.errors.no_matrix'));
        }
        if (count($this->errors) > $errorCount || $this->period === null || $this->matrix === null || $inherent[0] === null || $inherent[1] === null) {
            return null;
        }

        $fromInherent = ! $hasResidual;
        $residual = $fromInherent ? $inherent : $residual;
        if ($residual[0] === null || $residual[1] === null) {
            return null;
        }
        if ($this->matrix->scoreFor($residual[0], $residual[1]) > $this->matrix->scoreFor($inherent[0], $inherent[1])) {
            $this->fail($row, RiskImportColumn::ResidualLikelihood, __('risks.import.errors.residual_above_inherent'));

            return null;
        }

        return new RiskImportAssessment($this->period->id, $inherent[0], $inherent[1], $residual[0], $residual[1], $fromInherent, $ratedControls);
    }

    /**
     * Efektivitas yang kosong diisi nilai sementara yang ditinjau Risk Officer; Desain T selalu Tidak Efektif.
     *
     * @param  list<string>  $controls
     * @param  callable(RiskImportColumn): string  $value
     * @return list<array{name: string, design: ControlDesign, effectiveness: ControlEffectiveness}>
     */
    private function ratedControls(int $row, array $controls, callable $value): array
    {
        if ($controls === []) {
            foreach ([RiskImportColumn::ControlDesigns, RiskImportColumn::ControlEffectiveness] as $column) {
                if ($value($column) !== '') {
                    $this->fail($row, $column, __('risks.import.errors.controls_required'));
                }
            }

            return [];
        }

        if ($value(RiskImportColumn::ControlDesigns) === '') {
            $this->fail($row, RiskImportColumn::ControlDesigns, __('risks.import.errors.design_required'));

            return [];
        }

        $designs = $this->codes($row, RiskImportColumn::ControlDesigns, $value(RiskImportColumn::ControlDesigns), count($controls), array_column(ControlDesign::cases(), 'value'));
        $ratings = $this->codes($row, RiskImportColumn::ControlEffectiveness, $value(RiskImportColumn::ControlEffectiveness), count($controls), array_keys(self::EFFECTIVENESS));

        $rated = [];
        foreach ($controls as $index => $name) {
            $design = ControlDesign::tryFrom($designs[$index] ?? '');
            if ($design === null) {
                continue;
            }

            $effectiveness = isset($ratings[$index])
                ? self::EFFECTIVENESS[$ratings[$index]]
                : ($design === ControlDesign::Missing ? ControlEffectiveness::Ineffective : ControlEffectiveness::PartiallyEffective);

            if (! $design->allows($effectiveness)) {
                $this->fail($row, RiskImportColumn::ControlEffectiveness, __('risks.import.errors.design_missing', ['control' => mb_strimwidth($name, 0, 60, '...')]));
            }

            $rated[] = ['name' => $name, 'design' => $design, 'effectiveness' => $effectiveness];
        }

        return $rated;
    }

    /**
     * Satu kode per butir dengan urutan yang sama, atau satu kode saja yang berlaku untuk semua butir.
     *
     * @param  list<string>  $allowed
     * @return list<string>
     */
    private function codes(int $row, RiskImportColumn $column, string $value, int $itemCount, array $allowed): array
    {
        $codes = array_values(array_filter(array_map(
            fn (string $line): string => mb_strtoupper(trim($line)),
            preg_split('/\R/u', $value) ?: [],
        ), fn (string $line): bool => $line !== ''));

        if ($codes === []) {
            return [];
        }

        if (array_diff($codes, $allowed) !== []) {
            $this->fail($row, $column, __('risks.import.errors.invalid_code', ['codes' => implode(', ', $allowed)]));

            return [];
        }

        if (count($codes) === 1) {
            return array_fill(0, max($itemCount, 1), $codes[0]);
        }

        if (count($codes) !== $itemCount) {
            $this->fail($row, $column, __('risks.import.errors.code_count', ['count' => $itemCount]));

            return [];
        }

        return $codes;
    }

    private function yesNo(int $row, RiskImportColumn $column, string $value): bool
    {
        $answer = mb_strtolower($value);
        if (in_array($answer, ['', 'tidak', 'no'], true)) {
            return false;
        }

        if (! in_array($answer, ['ya', 'yes'], true)) {
            $this->fail($row, $column, __('risks.import.errors.invalid_yes_no'));
        }

        return true;
    }

    private function score(int $row, RiskImportColumn $column, string $value, ?int $max): ?int
    {
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{1,2}$/', $value) !== 1) {
            $this->fail($row, $column, __('risks.import.errors.invalid_score'));

            return null;
        }

        $score = (int) $value;
        if ($max !== null && ($score < 1 || $score > $max)) {
            $this->fail($row, $column, __('risks.import.errors.score_range', ['max' => $max]));

            return null;
        }

        return $score;
    }

    private function checkLength(int $row, RiskImportColumn $column, string $value, int $max): void
    {
        if (mb_strlen($value) > $max) {
            $this->fail($row, $column, __('risks.import.errors.too_long', ['max' => $max]));
        }
    }

    // Diterima: tanggal Excel (sudah diubah ke Y-m-d oleh pembaca), 2027-02-10, atau 10/02/2027 (juga 10-02-2027, 10.02.2027).
    private function parseDate(string $value): ?CarbonImmutable
    {
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m) === 1) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', $value, $m) === 1) {
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        if (! checkdate($month, $day, $year) || $year < 1900) {
            return null;
        }

        return CarbonImmutable::create($year, $month, $day)->startOfDay();
    }

    /**
     * @return Collection<int, User>
     */
    private function ownerCandidates(OrgUnit $unit): Collection
    {
        return $this->owners[$unit->id] ??= Risk::ownerCandidatesFor($unit)->toBase();
    }

    private function fail(int $row, RiskImportColumn $column, string $message): void
    {
        $this->errors[] = new RiskImportError($row, $column->label(), $message);
    }
}
