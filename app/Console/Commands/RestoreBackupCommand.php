<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Backup\Actions\RestoreBackupAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

// NFR-07: menimpa seluruh data dengan isi arsip, jadi selalu meminta konfirmasi kecuali --force.
class RestoreBackupCommand extends Command
{
    protected $signature = 'rms:restore {file : Jalur arsip, atau nama arsip di folder backup}
        {--password= : Password arsip bila RMS_BACKUP_PASSWORD dipakai saat backup}
        {--force : Lewati konfirmasi}
        {--no-maintenance : Jangan mengaktifkan mode pemeliharaan selama restore}';

    protected $description = 'Memulihkan database dan file privat dari arsip backup (NFR-07)';

    public function handle(RestoreBackupAction $restore): int
    {
        $path = $this->resolve((string) $this->argument('file'));

        if ($path === null) {
            $this->error('Arsip tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Restore akan MENIMPA seluruh data dan file saat ini dengan isi arsip. Lanjutkan?')) {
            return self::FAILURE;
        }

        $maintenance = ! $this->option('no-maintenance');
        $maintenance && $this->callSilently('down');

        try {
            $result = $restore->execute($path, $this->passwordOption() ?? (is_string(config('rms.backup.password')) ? config('rms.backup.password') : null));
        } catch (Throwable $e) {
            $this->error('Restore gagal: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $maintenance && $this->callSilently('up');
        }

        $this->info('Restore selesai; '.$result['files'].' file dipulihkan. Jalankan php artisan migrate bila arsip berasal dari versi aplikasi yang lebih lama.');

        return self::SUCCESS;
    }

    private function passwordOption(): ?string
    {
        $password = $this->option('password');

        return is_string($password) && $password !== '' ? $password : null;
    }

    private function resolve(string $file): ?string
    {
        if (is_file($file)) {
            return $file;
        }

        $disk = Storage::disk((string) config('rms.backup.disk'));

        return $disk->exists($file) ? $disk->path($file) : null;
    }
}
