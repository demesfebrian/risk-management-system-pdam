<?php

declare(strict_types=1);

namespace App\Domain\Contexts\Actions;

use App\Domain\Contexts\Data\RiskContextData;
use App\Domain\Contexts\Exceptions\ObjectiveInUseException;
use App\Domain\Contexts\Models\RiskContext;
use App\Domain\Contexts\Models\RiskContextObjective;
use App\Domain\Contexts\Models\RiskContextRegulation;
use App\Domain\Contexts\Models\RiskContextStakeholder;
use App\Domain\Risks\Models\Risk;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Baris dicocokkan lewat id, bukan posisi, karena sasaran dirujuk risiko dan tidak boleh tertukar saat baris lain dihapus.
class SyncRiskContextRowsAction
{
    public function execute(RiskContext $context, RiskContextData $data): void
    {
        $kept = array_filter(array_column($data->objectives, 'id'));
        self::ensureObjectivesUnused($context->objectives()->whereNotIn('id', $kept)->pluck('id')->all());

        $this->sync($context->objectives(), $data->objectives);
        $this->sync($context->stakeholders(), $data->stakeholders);
        $this->sync($context->regulations(), $data->regulations);
    }

    /**
     * @param  array<int, int>  $objectiveIds
     */
    public static function ensureObjectivesUnused(array $objectiveIds): void
    {
        $codes = Risk::query()->whereIn('risk_context_objective_id', $objectiveIds)->orderBy('code')->pluck('code')->all();

        if ($codes !== []) {
            throw new ObjectiveInUseException(array_values($codes));
        }
    }

    /**
     * @param  HasMany<RiskContextObjective, RiskContext>|HasMany<RiskContextStakeholder, RiskContext>|HasMany<RiskContextRegulation, RiskContext>  $relation
     * @param  list<array<string, mixed>>  $rows
     */
    private function sync(HasMany $relation, array $rows): void
    {
        $existing = $relation->get()->keyBy('id');

        foreach ($rows as $index => $row) {
            $current = $row['id'] !== null ? $existing->pull($row['id']) : null;
            $attributes = [...$row, 'position' => $index + 1];
            unset($attributes['id']);

            if ($current === null) {
                $relation->create($attributes);
            } else {
                $current->fill($attributes)->save();
            }
        }

        $existing->each->delete();
    }
}
