<?php

declare(strict_types=1);

namespace App\Domain\Risks\Enums;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// Urutan case = urutan kolom pada template impor (FR-RR-05).
enum RiskImportColumn: string
{
    case UnitCode = 'unit_code';
    case CategoryCode = 'category_code';
    case Title = 'title';
    case Description = 'description';
    case Objective = 'objective';
    case Causes = 'causes';
    case Impacts = 'impacts';
    case OwnerUsername = 'owner_username';
    case IdentifiedAt = 'identified_at';
    case SopCode = 'sop_code';
    case SopReference = 'sop_reference';
    case InherentLikelihood = 'inherent_likelihood';
    case InherentImpact = 'inherent_impact';
    case ResidualLikelihood = 'residual_likelihood';
    case ResidualImpact = 'residual_impact';
    case Controls = 'controls';

    public function label(): string
    {
        return __('risks.import.columns.'.$this->value);
    }

    public function letter(): string
    {
        return Coordinate::stringFromColumnIndex(array_search($this, self::cases(), true) + 1);
    }

    public function isRequired(): bool
    {
        return in_array($this, [self::UnitCode, self::CategoryCode, self::Title, self::Causes, self::Impacts, self::OwnerUsername, self::IdentifiedAt], true);
    }

    public static function last(): self
    {
        $cases = self::cases();

        return $cases[array_key_last($cases)];
    }
}
