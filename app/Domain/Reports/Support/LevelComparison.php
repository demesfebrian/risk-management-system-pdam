<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\Assessments\Enums\ScoreType;
use App\Domain\Assessments\Models\RiskAssessment;
use App\Domain\Reports\Data\ReportCell;

// Pembandingan level residual antarperiode untuk Formulir D.5 dan laporan Tim MR.
final class LevelComparison
{
    public static function level(?RiskAssessment $assessment): ?ReportCell
    {
        $score = $assessment?->score(ScoreType::Residual);

        return $assessment !== null && $score !== null
            ? new ReportCell($score->score.' '.$score->level_name."\n".$assessment->period->name, $score->level_color)
            : null;
    }

    public static function direction(?RiskAssessment $previous, ?RiskAssessment $current): ?string
    {
        $key = self::directionKey($previous, $current);

        return $key !== null ? __('reports.monitoring.directions.'.$key) : null;
    }

    // Besaran dari matriks yang berbeda tidak sebanding, sehingga tidak pernah menghasilkan naik atau turun.
    public static function directionKey(?RiskAssessment $previous, ?RiskAssessment $current): ?string
    {
        $before = $previous?->score(ScoreType::Residual);
        $now = $current?->score(ScoreType::Residual);

        if ($previous === null || $current === null || $before === null || $now === null) {
            return null;
        }

        return match (true) {
            $previous->risk_matrix_id !== $current->risk_matrix_id => 'different_matrix',
            $now->score > $before->score => 'up',
            $now->score < $before->score => 'down',
            default => 'same',
        };
    }
}
