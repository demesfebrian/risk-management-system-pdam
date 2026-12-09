<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Exceptions\RiskCategoryInUseException;
use App\Domain\MasterData\Models\RiskCategory;

// Kategori yang sudah dipakai cukup dinonaktifkan agar riwayat data tetap utuh.
class DeleteRiskCategoryAction
{
    public function execute(RiskCategory $category): void
    {
        if ($category->children()->exists()) {
            throw new RiskCategoryInUseException();
        }

        $category->delete();
    }
}
