<?php

declare(strict_types=1);

namespace Database\Seeders\Pdam;

use App\Domain\MasterData\Actions\InstallBpkpTaxonomyAction;
use Illuminate\Database\Seeder;

// Taksonomi default mengikuti Buku Pedoman MR v8: 12 kategori BPKP dan daftar Area Proses. Kategori yang
// sudah ada (berdasarkan kode) tidak ditimpa agar perubahan Risk Admin tetap aman saat seeder dijalankan ulang.
class RiskTaxonomySeeder extends Seeder
{
    public function run(): void
    {
        app(InstallBpkpTaxonomyAction::class)->execute(deactivateLegacy: false);
    }
}
