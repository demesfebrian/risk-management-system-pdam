<?php

declare(strict_types=1);

namespace App\Domain\Assessments\Enums;

// Buku Pedoman v8: desain pengendalian A (ada) atau T (tidak ada).
enum ControlDesign: string
{
    case Exists = 'A';
    case Missing = 'T';

    public function label(): string
    {
        return __('assessments.design.'.$this->value);
    }

    /**
     * Desain T berarti tidak ada pengendalian yang berjalan, jadi efektivitasnya hanya boleh Tidak Efektif.
     */
    public function allows(ControlEffectiveness $effectiveness): bool
    {
        return $this !== self::Missing || $effectiveness === ControlEffectiveness::Ineffective;
    }
}
