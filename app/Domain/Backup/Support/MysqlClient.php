<?php

declare(strict_types=1);

namespace App\Domain\Backup\Support;

use RuntimeException;
use Symfony\Component\Process\Process;

// NFR-07: membungkus mysqldump dan mysql. Password dikirim lewat MYSQL_PWD agar tidak tampil di daftar proses.
class MysqlClient
{
    public function dump(string $target): void
    {
        $this->run(new Process([
            (string) config('rms.backup.mysqldump_binary'),
            ...$this->connectionArguments(),
            '--single-transaction', '--quick', '--routines', '--triggers', '--no-tablespaces',
            '--default-character-set=utf8mb4',
            '--result-file='.$target,
            $this->database(),
        ]));

        if (! is_file($target) || filesize($target) === 0) {
            throw new RuntimeException('mysqldump tidak menghasilkan file.');
        }
    }

    public function import(string $source): void
    {
        $input = fopen($source, 'rb');
        if ($input === false) {
            throw new RuntimeException('File SQL tidak dapat dibaca.');
        }

        try {
            $process = new Process([
                (string) config('rms.backup.mysql_binary'),
                ...$this->connectionArguments(),
                '--default-character-set=utf8mb4',
                $this->database(),
            ]);
            $process->setInput($input);
            $this->run($process);
        } finally {
            fclose($input);
        }
    }

    private function run(Process $process): void
    {
        $process->setTimeout((float) config('rms.backup.timeout_seconds'));
        $process->setEnv(['MYSQL_PWD' => (string) $this->connection()['password']]);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'Perintah MySQL gagal.');
        }
    }

    /**
     * @return list<string>
     */
    private function connectionArguments(): array
    {
        $connection = $this->connection();
        $socket = (string) ($connection['unix_socket'] ?? '');

        return $socket !== ''
            ? ['--socket='.$socket, '--user='.$connection['username']]
            : ['--host='.$connection['host'], '--port='.$connection['port'], '--user='.$connection['username']];
    }

    private function database(): string
    {
        return (string) $this->connection()['database'];
    }

    /**
     * @return array<string, mixed>
     */
    private function connection(): array
    {
        $name = (string) config('database.default');
        $connection = config("database.connections.{$name}");
        throw_unless(is_array($connection) && in_array($connection['driver'] ?? null, ['mysql', 'mariadb'], true), RuntimeException::class, 'Backup hanya mendukung MySQL.');

        return $connection;
    }
}
