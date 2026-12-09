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
     */
    public function execute(Risk $risk, array $causes, array $impacts): void
    {
        $this->sync($risk->causes(), $causes);
        $this->sync($risk->impacts(), $impacts);
    }

    /**
     * @param  HasMany<RiskCause, Risk>|HasMany<RiskImpact, Risk>  $relation
     * @param  list<string>  $descriptions
     */
    private function sync(HasMany $relation, array $descriptions): void
    {
        $existing = $relation->get()->values();

        foreach ($descriptions as $index => $description) {
            $row = $existing->get($index);

            if ($row === null) {
                $relation->create(['description' => $description, 'position' => $index + 1]);
            } else {
                $row->fill(['description' => $description, 'position' => $index + 1])->save();
            }
        }

        $existing->slice(count($descriptions))->each->delete();
    }
}
