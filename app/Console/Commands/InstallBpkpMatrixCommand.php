<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\MasterData\Actions\CreateBpkpRiskMatrixAction;
use App\Domain\MasterData\Exceptions\AppetiteExceedsMatrixException;
use Illuminate\Console\Command;

class InstallBpkpMatrixCommand extends Command
{
    protected $signature = 'rms:install-bpkp-matrix {--activate : Jadikan matriks aktif}';

    protected $description = 'Membuat Matriks BPKP 5x5 sesuai Buku Pedoman MR tanpa mengubah matriks lama';

    public function handle(CreateBpkpRiskMatrixAction $create): int
    {
        try {
            $matrix = $create->execute((bool) $this->option('activate'));
        } catch (AppetiteExceedsMatrixException $exception) {
            $this->error('Matriks tidak dapat diaktifkan; selera melebihi besaran tertinggi: '.implode(', ', $exception->categoryNames));

            return self::FAILURE;
        }

        $this->info("{$matrix->name}: ".($matrix->is_active ? 'aktif' : 'tersimpan, belum aktif'));

        return self::SUCCESS;
    }
}
