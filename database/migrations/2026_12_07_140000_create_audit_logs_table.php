<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    private const array APPEND_ONLY_TABLES = ['audit_logs', 'security_logs', 'risk_period_logs'];

    public function up(): void
    {
        // FR-AT-01: user_id tanpa foreign key dan username disimpan sebagai salinan agar log tetap utuh
        // walau data pengguna berubah, sesuai retensi minimal 10 tahun (NFR-08).
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('username', 50)->nullable();
            $table->string('event', 20)->index();
            $table->string('auditable_type', 50);
            $table->unsignedBigInteger('auditable_id');
            $table->string('auditable_label')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['auditable_type', 'auditable_id']);
        });

        // FR-AT-03: penolakan di tingkat database juga, sehingga query langsung pun tidak bisa mengubah log.
        if (DB::getDriverName() === 'mysql') {
            foreach (self::APPEND_ONLY_TABLES as $table) {
                foreach (['UPDATE', 'DELETE'] as $operation) {
                    $trigger = "{$table}_no_".strtolower($operation);
                    DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
                    DB::unprepared(
                        "CREATE TRIGGER {$trigger} BEFORE {$operation} ON {$table} FOR EACH ROW "
                        ."SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$table} bersifat append-only'"
                    );
                }
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            foreach (self::APPEND_ONLY_TABLES as $table) {
                DB::unprepared("DROP TRIGGER IF EXISTS {$table}_no_update");
                DB::unprepared("DROP TRIGGER IF EXISTS {$table}_no_delete");
            }
        }

        Schema::dropIfExists('audit_logs');
    }
};
