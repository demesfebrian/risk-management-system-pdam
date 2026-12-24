<?php

declare(strict_types=1);

namespace App\Domain\Risks\Enums;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// Urutan case = urutan kolom pada template impor (FR-RR-05).
enum RiskImportColumn: string
{
    case UnitCode = 'unit_code';
    case CategoryCode = 'category_code';
    case ProcessArea = 'process_area';
    case Title = 'title';
    case Description = 'description';
    case Objective = 'objective';
    case Causes = 'causes';
    case CauseTypes = 'cause_types';
    case Impacts = 'impacts';
    case OwnerUsername = 'owner_username';
    case IdentifiedAt = 'identified_at';
    case PublicHealth = 'public_health';
    case SopCode = 'sop_code';
    case SopReference = 'sop_reference';
    case InherentLikelihood = 'inherent_likelihood';
    case InherentImpact = 'inherent_impact';
    case ResidualLikelihood = 'residual_likelihood';
    case ResidualImpact = 'residual_impact';
    case Controls = 'controls';
    case ControlDesigns = 'control_designs';
    case ControlEffectiveness = 'control_effectiveness';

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
        return in_array($this, [self::UnitCode, self::CategoryCode, self::ProcessArea, self::Title, self::Causes, self::CauseTypes, self::Impacts, self::OwnerUsername, self::IdentifiedAt], true);
    }

    /**
     * Susunan kolom sebelum Area Proses, C/UC, dan Desain A/T, dipakai untuk mengenali templat lama.
     *
     * @return list<self>
     */
    public static function legacyLayout(): array
    {
        return array_values(array_filter(self::cases(), fn (self $column): bool => ! in_array($column, [self::ProcessArea, self::CauseTypes, self::PublicHealth, self::ControlDesigns, self::ControlEffectiveness], true)));
    }

    public static function last(): self
    {
        $cases = self::cases();

        return $cases[array_key_last($cases)];
    }
}
