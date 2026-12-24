<?php

declare(strict_types=1);

namespace App\Domain\Risks\Data;

use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Models\Risk;

final readonly class RiskMigrationProposal
{
    /**
     * @param  list<RiskCategory>  $categories  satu kategori: usulan sistem; selain itu dipilih orang
     */
    public function __construct(
        public Risk $risk,
        public bool $legacyCategory,
        public array $categories,
        public ?ProcessArea $area,
        public bool $needsReassessment,
        public bool $hasAcceptance,
    ) {
    }

    public function suggested(): ?RiskCategory
    {
        return count($this->categories) === 1 ? $this->categories[0] : null;
    }
}
