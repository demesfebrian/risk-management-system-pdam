<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\RiskCategoryData;
use App\Domain\MasterData\Models\RiskCategory;
use InvalidArgumentException;

class CreateRiskCategoryAction
{
    public function execute(RiskCategoryData $data): RiskCategory
    {
        // Penjaga terakhir untuk taksonomi 2 level; pesan ramah pengguna datang dari validasi UI.
        if ($data->parentId !== null && ! RiskCategory::topLevel()->whereKey($data->parentId)->exists()) {
            throw new InvalidArgumentException('Induk harus kategori level 1.');
        }

        return RiskCategory::create($data->toAttributes());
    }
}
