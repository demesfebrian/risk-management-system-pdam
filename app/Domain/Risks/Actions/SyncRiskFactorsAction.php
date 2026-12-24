<?php

declare(strict_types=1);

namespace App\Domain\Risks\Actions;

use App\Domain\Risks\Models\Risk;
use App\Domain\Risks\Models\RiskCause;
use App\Domain\Risks\Models\RiskImpact;
use Illuminate\Database\Eloquent\Relations\HasMany;

// FR-RR-02. Baris diperbarui per posisi lewat model agar setiap perubahan tercatat di audit trail (FR-AT-01).
class SyncRiskFactorsAction
{
    /**
     * @param  list<string>  $causes
     * @param  list<string>  $impacts
     * @param  list<?string>  $causeTypes  C atau UC per penyebab; kosong berarti belum ditandai
     */
    public function execute(Risk $risk, array $causes, array $impacts, array $causeTypes = []): void
    {
        $this->sync($risk->causes(), $causes, array_map(fn (int $index): array => ['controllability' => $causeTypes[$index] ?? null], array_keys($causes)));
        $this->sync($risk->impacts(), $impacts);
    }

    /**
     * @param  HasMany<RiskCause, Risk>|HasMany<RiskImpact, Risk>  $relation
     * @param  list<string>  $descriptions
     * @param  list<array<string, mixed>>  $extra  atribut tambahan per baris, sesuai urutan $descriptions
     */
    private function sync(HasMany $relation, array $descriptions, array $extra = []): void
    {
        $existing = $relation->get()->values();

        foreach ($descriptions as $index => $description) {
            $row = $existing->get($index);
            $attributes = ['description' => $description, 'position' => $index + 1, ...($extra[$index] ?? [])];

            if ($row === null) {
                $relation->create($attributes);
            } else {
                $row->fill($attributes)->save();
            }
        }

        $existing->slice(count($descriptions))->each->delete();
    }
}
