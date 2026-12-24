<?php

declare(strict_types=1);

namespace App\Domain\MasterData\Actions;

use App\Domain\MasterData\Data\BpkpTaxonomyTemplate as Template;
use App\Domain\MasterData\Models\ProcessArea;
use App\Domain\MasterData\Models\RiskCategory;
use Illuminate\Support\Facades\DB;

// Kategori lama dinonaktifkan, bukan dihapus, agar risiko lama tetap menampilkan kategorinya.
// Isian yang sudah ada tidak ditimpa sehingga perubahan Risk Admin aman saat dijalankan ulang.
class InstallBpkpTaxonomyAction
{
    /**
     * @return array{categories: int, process_areas: int, deactivated: int}
     */
    public function execute(bool $deactivateLegacy = true): array
    {
        return DB::transaction(function () use ($deactivateLegacy): array {
            $categories = 0;
            foreach (Template::CATEGORIES as $row) {
                $category = RiskCategory::firstOrCreate(['code' => $row['code']], [
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'appetite' => Template::APPETITE,
                    'tolerance_description' => $row['tolerance'],
                    'allows_acceptance' => ! in_array($row['code'], Template::NO_ACCEPTANCE, true),
                    'is_active' => true,
                ]);
                $categories += $category->wasRecentlyCreated ? 1 : 0;
            }

            $areas = 0;
            foreach (Template::PROCESS_AREAS as $row) {
                $area = ProcessArea::firstOrCreate(['name' => $row['name']], ['scope' => $row['scope'], 'is_active' => true]);
                $areas += $area->wasRecentlyCreated ? 1 : 0;
            }

            $deactivated = 0;
            if ($deactivateLegacy) {
                RiskCategory::query()
                    ->whereNotIn('code', array_column(Template::CATEGORIES, 'code'))
                    ->where('is_active', true)
                    ->get()
                    ->each(function (RiskCategory $category) use (&$deactivated): void {
                        $category->forceFill(['is_active' => false])->save();
                        $deactivated++;
                    });
            }

            return ['categories' => $categories, 'process_areas' => $areas, 'deactivated' => $deactivated];
        });
    }
}
