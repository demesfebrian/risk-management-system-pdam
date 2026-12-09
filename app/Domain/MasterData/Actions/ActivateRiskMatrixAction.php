<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Exceptions\AppetiteExceedsMatrixException;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Support\Facades\DB;

// Hanya satu matriks aktif pada satu waktu (BR-01: level ditentukan dari matriks aktif).
class ActivateRiskMatrixAction
{
    public function execute(RiskMatrix $matrix): void
    {
        // Appetite/tolerance di atas skor maksimum matriks baru tidak akan pernah terlampaui, sehingga BR-03 tak berlaku.
        $conflicting = RiskCategory::query()
            ->where(fn ($query) => $query->where('appetite', '>', $matrix->maxScore())->orWhere('tolerance', '>', $matrix->maxScore()))
            ->pluck('name')
            ->all();

        if ($conflicting !== []) {
            throw new AppetiteExceedsMatrixException($conflicting);
        }

        DB::transaction(function () use ($matrix): void {
            RiskMatrix::query()->whereKeyNot($matrix->id)->where('is_active', true)->get()
                ->each(fn (RiskMatrix $other) => $other->forceFill(['is_active' => false])->save());
            $matrix->forceFill(['is_active' => true])->save();
        });
    }
}
