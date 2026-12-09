<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\MasterData\Actions\CreateRiskMatrixAction;
use App\Domain\MasterData\Models\RiskMatrix;
use App\Domain\MasterData\Models\RiskPeriod;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Hanya kepala penilaian; skor dan kontrol dibuat lewat CreateRiskAssessmentAction.
 *
 * @extends Factory<RiskAssessment>
 */
class RiskAssessmentFactory extends Factory
{
    protected $model = RiskAssessment::class;

    public function definition(): array
    {
        return [
            'risk_id' => Risk::factory(),
            'risk_period_id' => RiskPeriod::factory(),
            'risk_matrix_id' => fn (): int => (RiskMatrix::active() ?? app(CreateRiskMatrixAction::class)->execute('Matriks Uji', 5, 5, activate: true))->id,
            'created_by' => User::factory(),
        ];
    }
}
