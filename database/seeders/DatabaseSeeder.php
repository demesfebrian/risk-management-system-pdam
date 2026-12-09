<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Tidak ada akun dengan password default (OSR-03); Super Admin dibuat lewat `php artisan rms:install`.
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            DefaultRiskMatrixSeeder::class,
            Pdam\RiskTaxonomySeeder::class,
            Pdam\KriLibrarySeeder::class,
            Pdam\IncidentTypeSeeder::class,
            Pdam\LibraryTemplateSeeder::class,
        ]);
    }
}
