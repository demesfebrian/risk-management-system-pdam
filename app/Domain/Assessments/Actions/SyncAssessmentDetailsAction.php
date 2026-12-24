<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Actions;

use App\Domain\Assessments\Data\RiskAssessmentData;
use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Exceptions\ResidualIncreaseNotJustifiedException;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Assessments\Models\RiskAssessmentScore;
use App\Domain\MasterData\Actions\CalculateRiskScoreAction;
use App\Domain\MasterData\Models\RiskMatrix;
use InvalidArgumentException;

// Skor dan kontrol disimpan lewat model agar setiap perubahan tercatat di audit trail (FR-AT-01).
class SyncAssessmentDetailsAction
{
    public function __construct(private readonly CalculateRiskScoreAction $calculateScore)
    {
    }

    public function execute(RiskAssessment $assessment, RiskAssessmentData $data, RiskMatrix $matrix): void
    {
        // BR-01: skor dan level dihitung dari matriks aktif, tidak pernah diterima dari input.
        $scores = [];
        foreach ($data->scores() as $type => $input) {
            $scores[$type] = $input !== null ? $this->calculateScore->execute($input->likelihood, $input->impact, $matrix) : null;
        }

        $inherent = $scores[ScoreType::Inherent->value]->score ?? 0;
        $residual = $scores[ScoreType::Residual->value]->score ?? 0;
        $reason = filled($data->residualIncreaseReason) ? trim((string) $data->residualIncreaseReason) : null;

        if ($residual > $inherent && $reason === null) {
            throw new ResidualIncreaseNotJustifiedException($inherent, $residual);
        }

        $assessment->fill(['residual_increase_reason' => $residual > $inherent ? $reason : null])->save();

        $existing = $assessment->scores()->get()->keyBy(fn (RiskAssessmentScore $score): string => $score->type->value);

        foreach ($data->scores() as $type => $input) {
            $row = $existing->get($type);
            $score = $scores[$type];

            if ($input === null || $score === null) {
                $row?->delete();

                continue;
            }

            $attributes = [
                'type' => $type,
                'likelihood' => $score->likelihood,
                'impact' => $score->impact,
                'score' => $score->score,
                'level_name' => $score->level->name,
                'level_color' => $score->level->color,
                'justification' => trim($input->justification),
            ];

            $row === null ? $assessment->scores()->create($attributes) : $row->fill($attributes)->save();
        }

        // Penjaga di luar validasi formulir, sehingga impor dan jalur lain tidak bisa menyimpan desain T yang efektif.
        foreach ($data->controls as $control) {
            if ($control->design !== null && ! $control->design->allows($control->effectiveness)) {
                throw new InvalidArgumentException('Pengendalian dengan desain T hanya boleh berefektivitas Tidak Efektif.');
            }
        }

        $controls = $assessment->controls()->get()->values();
        foreach ($data->controls as $index => $control) {
            $attributes = [
                'name' => trim($control->name),
                'type' => $control->type,
                'design' => $control->design,
                'effectiveness' => $control->effectiveness,
                'description' => filled($control->description) ? trim((string) $control->description) : null,
                'position' => $index + 1,
            ];

            $row = $controls->get($index);
            $row === null ? $assessment->controls()->create($attributes) : $row->fill($attributes)->save();
        }
        $controls->slice(count($data->controls))->each->delete();
    }
}
