<?php

declare(strict_types=1);

namespace App\Domain\Backup\Actions;

use App\Domain\Backup\Support\MysqlClient;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

// NFR-07: memulihkan database dan file privat dari arsip. File pada disk yang ada di arsip diganti seluruhnya,
// sehingga hasil restore sama dengan kondisi saat backup dibuat.
class RestoreBackupAction
{
    public function __construct(private readonly MysqlClient $mysql)
    {
    }

    /**
     * @return array{files: int}
     */
    public function execute(string $archive, ?string $password = null): array
    {
        $work = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rms-restore-'.Str::random(12);
        File::makeDirectory($work, 0700, true);

        try {
            $this->extract($archive, $work, $password);
            $this->verify($work);
            $this->mysql->import($work.DIRECTORY_SEPARATOR.'database.sql');

            return ['files' => $this->restoreFiles($work.DIRECTORY_SEPARATOR.'files')];
        } finally {
            File::deleteDirectory($work);
        }
    }

    private function extract(string $archive, string $target, ?string $password): void
    {
        $zip = new ZipArchive();
        throw_unless($zip->open($archive) === true, RuntimeException::class, 'Arsip tidak dapat dibuka.');

        // Nama entri divalidasi agar arsip yang dimanipulasi tidak menulis di luar folder kerja.
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            throw_if(str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, ':'), RuntimeException::class, 'Arsip memuat jalur yang tidak aman.');
        }

        if ($password !== null && $password !== '') {
            $zip->setPassword($password);
        }

        $extracted = @$zip->extractTo($target);
        $zip->close();
        throw_unless($extracted, RuntimeException::class, 'Arsip gagal diekstrak; periksa password arsip.');
    }

    private function verify(string $work): void
    {
        $manifest = $work.DIRECTORY_SEPARATOR.'manifest.json';
        $sql = $work.DIRECTORY_SEPARATOR.'database.sql';
        throw_unless(is_file($manifest) && is_file($sql), RuntimeException::class, 'Arsip bukan backup RMS yang valid.');

        $data = json_decode((string) file_get_contents($manifest), true);
        throw_unless(is_array($data) && ($data['sql_sha256'] ?? null) === hash_file('sha256', $sql), RuntimeException::class, 'Checksum database tidak cocok; arsip rusak.');
    }

    private function restoreFiles(string $source): int
    {
        if (! is_dir($source)) {
            return 0;
        }

        $count = 0;
        $allowed = (array) config('rms.backup.file_disks');

        foreach (File::directories($source) as $directory) {
            $name = basename($directory);

            if (! in_array($name, $allowed, true)) {
                continue;
            }

            $root = rtrim(Storage::disk($name)->path(''), '/\\');
            File::deleteDirectory($root, true);
            File::ensureDirectoryExists($root);
            File::copyDirectory($directory, $root);
            $count += count(File::allFiles($directory, true));
        }

        return $count;
    }
}
