<?php

declare(strict_types=1);

namespace App\Domain\Backup\Actions;

use App\Domain\Backup\Support\BackupFiles;
use App\Domain\Backup\Support\MysqlClient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

// NFR-07: satu arsip zip berisi dump database, file privat, dan manifest berisi checksum untuk verifikasi saat restore.
// Pada hari mingguan, arsip yang sama disalin sebagai salinan mingguan agar retensi 1 tahun tidak memakai dump kedua.
class CreateBackupAction
{
    public function __construct(private readonly MysqlClient $mysql, private readonly PruneBackupsAction $prune)
    {
    }

    /**
     * @return list<string> nama arsip yang dibuat
     */
    public function execute(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now((string) config('app.display_timezone'));
        $work = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rms-backup-'.Str::random(12);
        File::makeDirectory($work, 0700, true);

        try {
            $sql = $work.DIRECTORY_SEPARATOR.'database.sql';
            $this->mysql->dump($sql);

            $archive = $work.DIRECTORY_SEPARATOR.'archive.zip';
            $this->zip($archive, $sql, $now);

            $disk = Storage::disk((string) config('rms.backup.disk'));
            $names = [BackupFiles::name($now, BackupFiles::DAILY)];
            $this->store($archive, $names[0]);

            if ($now->dayOfWeekIso === (int) config('rms.backup.weekly_day')) {
                $names[] = BackupFiles::name($now, BackupFiles::WEEKLY);
                $disk->copy($names[0], $names[1]);
            }
        } finally {
            File::deleteDirectory($work);
        }

        $this->prune->execute($now);

        return $names;
    }

    private function zip(string $path, string $sql, CarbonImmutable $now): void
    {
        $zip = new ZipArchive();
        throw_unless($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, RuntimeException::class, 'Arsip zip tidak dapat dibuat.');

        $password = config('rms.backup.password');
        $encrypt = is_string($password) && $password !== '';
        $entries = ['database.sql'];
        $zip->addFile($sql, 'database.sql');
        $files = 0;

        foreach ((array) config('rms.backup.file_disks') as $name) {
            $root = rtrim(Storage::disk((string) $name)->path(''), '/\\');

            if (! is_dir($root)) {
                continue;
            }

            foreach (File::allFiles($root, true) as $file) {
                $entry = 'files/'.$name.'/'.str_replace('\\', '/', $file->getRelativePathname());
                $zip->addFile($file->getPathname(), $entry);
                $entries[] = $entry;
                $files++;
            }
        }

        $zip->addFromString('manifest.json', (string) json_encode([
            'created_at' => $now->toIso8601String(),
            'database' => config('database.connections.'.config('database.default').'.database'),
            'sql_sha256' => hash_file('sha256', $sql),
            'file_count' => $files,
            'encrypted' => $encrypt,
        ], JSON_PRETTY_PRINT));
        $entries[] = 'manifest.json';

        if ($encrypt) {
            $zip->setPassword($password);
            foreach ($entries as $entry) {
                $zip->setEncryptionName($entry, ZipArchive::EM_AES_256);
            }
        }

        throw_unless($zip->close(), RuntimeException::class, 'Arsip zip gagal ditulis.');
    }

    private function store(string $archive, string $name): void
    {
        $stream = fopen($archive, 'rb');
        throw_if($stream === false, RuntimeException::class, 'Arsip tidak dapat dibaca.');

        try {
            Storage::disk((string) config('rms.backup.disk'))->writeStream($name, $stream);
        } finally {
            fclose($stream);
        }
    }
}
