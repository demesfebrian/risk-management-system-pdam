<?php

declare(strict_types=1);

namespace App\Domain\Backup\Actions;

use App\Domain\Backup\Support\BackupFiles;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

// NFR-07: arsip harian dihapus setelah 30 hari dan arsip mingguan setelah 1 tahun.
class PruneBackupsAction
{
    public function execute(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now((string) config('app.display_timezone'));
        $disk = Storage::disk((string) config('rms.backup.disk'));
        $deleted = 0;

        foreach (BackupFiles::all() as $name => $meta) {
            $days = (int) config($meta['kind'] === BackupFiles::WEEKLY ? 'rms.backup.weekly_retention_days' : 'rms.backup.daily_retention_days');

            if ($meta['at']->addDays($days)->lessThan($now)) {
                $disk->delete($name);
                $deleted++;
            }
        }

        return $deleted;
    }
}
