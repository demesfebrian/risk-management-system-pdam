<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Health\HealthChecker;
use Illuminate\Console\Command;

// NFR-12: sama dengan endpoint /health; keluar dengan kode 1 bila ada komponen wajib yang gagal.
class HealthCommand extends Command
{
    protected $signature = 'rms:health';

    protected $description = 'Memeriksa basis data, cache, penyimpanan, queue, dan scheduler (NFR-12)';

    public function handle(HealthChecker $checker): int
    {
        $report = $checker->run();

        $this->table(['Komponen', 'Status'], array_map(fn (string $name, string $state): array => [$name, $state], array_keys($report->toArray()['checks']), $report->toArray()['checks']));
        $this->line('Status: '.$report->status());

        return $report->httpStatus() === 200 ? self::SUCCESS : self::FAILURE;
    }
}
