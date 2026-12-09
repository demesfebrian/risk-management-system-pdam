<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Enums;

// FR-MD-01: direksi, bagian, sub-bagian, cabang / unit pelayanan, IPA.
enum OrgUnitLevel: string
{
    case Direksi = 'direksi';
    case Bagian = 'bagian';
    case SubBagian = 'sub_bagian';
    case Cabang = 'cabang';
    case Ipa = 'ipa';

    public function label(): string
    {
        return __('master-data.org_unit_levels.'.$this->value);
    }
}
