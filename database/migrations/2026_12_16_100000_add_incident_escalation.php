<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Pengaturan aplikasi yang diubah dari UI (OSR-09), mis. ambang eskalasi insiden (FR-LE-06).
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('incidents', function (Blueprint $table) {
            $table->timestamp('escalated_at')->nullable()->after('status');
            $table->index('escalated_at');
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropIndex(['escalated_at']);
            $table->dropColumn('escalated_at');
        });

        Schema::dropIfExists('app_settings');
    }
};
