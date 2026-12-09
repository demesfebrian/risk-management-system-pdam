<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\RiskMatrix;
use Illuminate\Database\Seeder;

// Matriks 5×5 default (FR-MD-03, OSR-05); dilewati bila sudah ada matriks agar konfigurasi Risk Admin aman.
class DefaultRiskMatrixSeeder extends Seeder
{
    public function run(CreateRiskMatrixAction $createMatrix): void
    {
        if (RiskMatrix::query()->exists()) {
            return;
        }

        $createMatrix->execute('Matriks Risiko 5×5', 5, 5, activate: true);
    }
}
