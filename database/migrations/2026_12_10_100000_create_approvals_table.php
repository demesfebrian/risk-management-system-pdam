<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-WF-03: riwayat persetujuan polimorfik agar modul mitigasi, KRI, dan insiden memakai tabel yang sama.
        // step disiapkan untuk jenjang approval tambahan (FR-WF-01); saat ini selalu 1.
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->string('approvable_type', 50);
            $table->unsignedBigInteger('approvable_id');
            $table->unsignedTinyInteger('step')->default(1);
            $table->string('action', 20);
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->text('comment')->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['approvable_type', 'approvable_id']);
        });

        // Riwayat persetujuan adalah bukti segregation of duties (BR-06), sehingga tidak boleh diubah atau dihapus.
        if (DB::getDriverName() === 'mysql') {
            foreach (['UPDATE', 'DELETE'] as $operation) {
                $trigger = 'approvals_no_'.strtolower($operation);
                DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
                DB::unprepared(
                    "CREATE TRIGGER {$trigger} BEFORE {$operation} ON approvals FOR EACH ROW "
                    ."SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'approvals bersifat append-only'"
                );
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS approvals_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS approvals_no_delete');
        }

        Schema::dropIfExists('approvals');
    }
};
