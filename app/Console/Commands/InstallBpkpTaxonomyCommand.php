<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\MasterData\Actions\InstallBpkpTaxonomyAction;
use Illuminate\Console\Command;

class InstallBpkpTaxonomyCommand extends Command
{
    protected $signature = 'rms:install-bpkp-taxonomy {--keep-legacy : Biarkan kategori lama tetap aktif}';

    protected $description = 'Menambah 12 kategori BPKP dan daftar Area Proses; kategori lama dinonaktifkan tanpa dihapus';

    public function handle(InstallBpkpTaxonomyAction $install): int
    {
        $result = $install->execute(! $this->option('keep-legacy'));

        $this->info("Kategori baru: {$result['categories']}; area proses baru: {$result['process_areas']}; kategori lama dinonaktifkan: {$result['deactivated']}.");

        return self::SUCCESS;
    }
}
