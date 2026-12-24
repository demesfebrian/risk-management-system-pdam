<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Support;

use App\Domain\Contexts\Enums\RiskContextStatus;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Contexts\Models\RiskContextObjective;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use Illuminate\Support\Collection;

// FR-CTX-03: sasaran yang dapat dipilih pada form risiko; dipakai form dan validasinya agar keduanya sama.
final class ContextObjectives
{
    /**
     * Konteks disetujui dengan periode paling baru untuk tiap unit.
     *
     * @param  list<int>  $unitIds
     * @return Collection<int, RiskContext>  berkunci org_unit_id
     */
    public static function approvedContexts(array $unitIds): Collection
    {
        // Urutan naik lalu keyBy, sehingga periode terbaru yang tersisa untuk tiap unit.
        return RiskContext::query()
            ->whereIn('org_unit_id', $unitIds)
            ->where('status', RiskContextStatus::Approved)
            ->with(['objectives', 'period'])
            ->orderBy(RiskPeriod::query()->select('start_date')->whereColumn('risk_periods.id', 'risk_contexts.risk_period_id'))
            ->orderBy('id')
            ->get()
            ->toBase()
            ->keyBy('org_unit_id');
    }

    /**
     * Sasaran yang sudah dipilih risiko tetap sah walau konteksnya sedang direvisi atau sudah berganti periode.
     *
     * @param  list<int>  $unitIds
     * @return array<int, Collection<int, RiskContextObjective>>  berkunci org_unit_id
     */
    public static function forUnits(array $unitIds, ?Risk $risk = null): array
    {
        $options = self::approvedContexts($unitIds)
            ->map(fn (RiskContext $context): Collection => $context->objectives
                ->each(fn (RiskContextObjective $objective) => $objective->setRelation('context', $context))
                ->toBase())
            ->all();

        $current = $risk?->contextObjective;
        if ($current !== null) {
            $unitId = $current->context->org_unit_id;
            $list = $options[$unitId] ?? collect();
            $options[$unitId] = $list->contains('id', $current->id) ? $list : $list->prepend($current);
        }

        return $options;
    }

    /**
     * @return list<int>
     */
    public static function ids(?int $unitId, ?Risk $risk = null): array
    {
        return $unitId === null ? [] : array_values((self::forUnits([$unitId], $risk)[$unitId] ?? collect())->pluck('id')->all());
    }
}
