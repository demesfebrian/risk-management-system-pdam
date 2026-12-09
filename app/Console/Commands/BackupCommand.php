<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Backup\Actions\CreateBackupAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

// NFR-07: dijalankan scheduler tiap hari; kegagalan dicatat ke log dan membuat perintah keluar dengan kode 1.
class BackupCommand extends Command
{
    protected $signature = 'rms:backup';

    protected $description = 'Membuat backup database dan file privat serta menghapus arsip yang melewati masa simpan (NFR-07)';

    public function handle(CreateBackupAction $backup): int
    {
        try {
            $names = $backup->execute();
        } catch (Throwable $e) {
            Log::error('Backup gagal: '.$e->getMessage());
            $this->error('Backup gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        foreach ($names as $name) {
            $this->info('Backup dibuat: '.$name);
        }

        return self::SUCCESS;
    }
}
