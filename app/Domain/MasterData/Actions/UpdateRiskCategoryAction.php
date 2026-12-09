<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\RiskCategoryData;
use App\Domain\MasterData\Models\RiskCategory;
use InvalidArgumentException;

class UpdateRiskCategoryAction
{
    public function execute(RiskCategory $category, RiskCategoryData $data): RiskCategory
    {
        if ($data->parentId !== null) {
            $validParent = $data->parentId !== $category->id
                && RiskCategory::topLevel()->whereKey($data->parentId)->exists();

            if (! $validParent || $category->children()->exists()) {
                throw new InvalidArgumentException('Taksonomi risiko hanya 2 level.');
            }
        }

        $category->update($data->toAttributes());

        return $category;
    }
}
