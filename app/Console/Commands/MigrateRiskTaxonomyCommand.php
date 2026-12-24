<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\MasterData\Exceptions\NoActiveRiskMatrixException;
use App\Domain\MasterData\Models\RiskCategory;
use App\Domain\Risks\Actions\ApplyRiskMigrationAction;
use App\Domain\Risks\Actions\BuildRiskMigrationSheetAction;
use App\Domain\Risks\Actions\ProposeRiskMigrationAction;
use App\Domain\Risks\Actions\ReadRiskMigrationSheetAction;
use App\Domain\Risks\Actions\UndoRiskMigrationAction;
use App\Domain\Risks\Data\RiskMigrationProposal;
use App\Domain\Risks\Exceptions\InvalidRiskImportFileException;
use App\Domain\Risks\Models\RiskMigrationBatch;
use App\Domain\Users\Enums\Permission;
use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use LogicException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Tanpa --execute perintah ini adalah mode uji: hanya melaporkan, tidak mengubah database.
class MigrateRiskTaxonomyCommand extends Command
{
    protected $signature = 'rms:migrate-risk-taxonomy
        {--sheet= : Tulis lembar periksa (.xlsx) ke path ini}
        {--decisions= : Lembar periksa yang sudah diisi pemilik risiko}
        {--undo= : Nomor pemindahan yang dibatalkan}
        {--by= : Username Risk Admin yang menjalankan; wajib bersama --execute}
        {--execute : Terapkan perubahan; tanpa ini hanya melaporkan}';

    protected $description = 'Memindahkan risiko dari kategori lama ke kategori BPKP dan menandai yang perlu dinilai ulang';

    public function handle(
        ProposeRiskMigrationAction $propose,
        BuildRiskMigrationSheetAction $buildSheet,
        ReadRiskMigrationSheetAction $readSheet,
        ApplyRiskMigrationAction $apply,
        UndoRiskMigrationAction $undo,
    ): int {
        $execute = (bool) $this->option('execute');
        $actor = $this->actor();
        if ($execute && $actor === null) {
            $this->error('Isi --by dengan username aktif yang berhak mengelola Data Master (Risk Admin).');

            return self::FAILURE;
        }

        $this->line('Database: '.DB::connection()->getDatabaseName());
        $this->warn($execute ? 'MODE TERAPKAN: perubahan disimpan.' : 'MODE UJI: tidak ada yang diubah.');

        try {
            return $this->option('undo') !== null
                ? $this->undo($undo, $actor, $execute)
                : $this->migrate($propose, $buildSheet, $readSheet, $apply, $actor, $execute);
        } catch (InvalidRiskImportFileException|LogicException $exception) {
            $this->error($exception->getMessage());
        } catch (NoActiveRiskMatrixException) {
            $this->error('Belum ada matriks aktif. Jalankan rms:install-bpkp-matrix --activate lebih dahulu.');
        }

        return self::FAILURE;
    }

    private function migrate(
        ProposeRiskMigrationAction $propose,
        BuildRiskMigrationSheetAction $buildSheet,
        ReadRiskMigrationSheetAction $readSheet,
        ApplyRiskMigrationAction $apply,
        ?User $actor,
        bool $execute,
    ): int {
        $proposals = $propose->execute();
        $legacy = array_filter($proposals, fn (RiskMigrationProposal $proposal): bool => $proposal->legacyCategory);

        $this->table(['Kode', 'Risiko', 'Kategori lama', 'Usulan kategori', 'Usulan area proses', 'Cara', 'Dinilai ulang'], array_map(fn (RiskMigrationProposal $proposal): array => [
            $proposal->risk->code,
            mb_strimwidth($proposal->risk->title, 0, 45, '...'),
            $proposal->risk->category->code.' '.mb_strimwidth($proposal->risk->category->name, 0, 30, '...'),
            $proposal->legacyCategory ? (implode(' / ', array_map(fn (RiskCategory $category): string => $category->name, $proposal->categories)) ?: 'tidak dikenal') : 'tetap',
            $proposal->area->name ?? 'diisi pemilik risiko',
            ! $proposal->legacyCategory ? '-' : __($proposal->suggested() !== null ? 'risks.migration.by_system' : 'risks.migration.by_person'),
            $proposal->needsReassessment ? 'ya' : 'tidak',
        ], $proposals));

        $bySystem = count(array_filter($legacy, fn (RiskMigrationProposal $proposal): bool => $proposal->suggested() !== null));
        $this->line('Kategori lama: '.count($legacy)." risiko ({$bySystem} usulan sistem, ".(count($legacy) - $bySystem).' dipilih orang).');
        $this->line('Perlu dinilai ulang: '.count(array_filter($proposals, fn (RiskMigrationProposal $proposal): bool => $proposal->needsReassessment)).' risiko.');

        $path = $this->option('sheet');
        if (is_string($path) && $path !== '') {
            // Lembar yang sudah diisi pemilik risiko tidak boleh tertimpa lembar kosong.
            if (file_exists($path)) {
                $this->error("Berkas {$path} sudah ada dan tidak ditimpa.");

                return self::FAILURE;
            }
            $spreadsheet = $buildSheet->execute($proposals);
            (new Xlsx($spreadsheet))->save($path);
            $spreadsheet->disconnectWorksheets();
            $this->info("Lembar periksa ditulis ke {$path}");
        }

        $decisions = [];
        $file = $this->option('decisions');
        if (is_string($file) && $file !== '') {
            $result = $readSheet->execute($file, $proposals);
            foreach ($result['errors'] as $error) {
                $this->error($error);
            }
            $decisions = $result['decisions'];
            $this->line('Sudah diperiksa: '.count($decisions)."; belum diperiksa: {$result['unreviewed']}; salah: ".count($result['errors']).'.');
            if ($result['errors'] !== []) {
                $this->error('Perbaiki baris yang salah; tidak ada yang diterapkan.');

                return self::FAILURE;
            }
        }

        if ($execute && $actor !== null) {
            $batch = $apply->execute($proposals, $decisions, $actor);
            $this->info("Pemindahan nomor {$batch->id} selesai: ".count($decisions).' kategori dipindahkan, '.$batch->items()->where('flagged', true)->count().' risiko ditandai perlu dinilai ulang.');
            $this->line("Untuk membatalkan: rms:migrate-risk-taxonomy --undo={$batch->id} --by={$actor->username} --execute");
        }

        return self::SUCCESS;
    }

    private function undo(UndoRiskMigrationAction $undo, ?User $actor, bool $execute): int
    {
        $batch = RiskMigrationBatch::find((int) $this->option('undo'));
        if ($batch === null) {
            $this->error('Nomor pemindahan tidak ditemukan.');

            return self::FAILURE;
        }

        $result = $undo->execute($batch, $actor ?? User::findOrFail($batch->applied_by), dryRun: ! $execute);
        $this->info(($execute ? 'Dikembalikan: ' : 'Akan dikembalikan: ').$result['restored'].' risiko.');
        if ($result['skipped'] !== []) {
            $this->warn('Dilewati karena sudah diubah sesudah pemindahan: '.implode(', ', $result['skipped']));
        }

        return self::SUCCESS;
    }

    private function actor(): ?User
    {
        $username = $this->option('by');
        $user = is_string($username) && $username !== '' ? User::query()->where('username', $username)->where('status', UserStatus::Active)->first() : null;

        return $user?->can(Permission::MasterDataManage->value) ? $user : null;
    }
}
