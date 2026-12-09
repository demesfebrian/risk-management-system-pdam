<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-RP-07: periode atau rentang tanggal tidak disimpan karena ditentukan saat laporan dibuat.
        Schema::create('report_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('format', 10);
            $table->string('frequency', 10);
            $table->unsignedTinyInteger('day');
            $table->foreignId('unit_id')->nullable()->constrained('org_units')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('risk_categories')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->date('last_run_on')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'frequency', 'day']);
            $table->index('user_id');
        });

        Schema::table('generated_reports', function (Blueprint $table) {
            $table->foreignId('schedule_id')->nullable()->after('user_id')->constrained('report_schedules')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('generated_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('schedule_id');
        });
        Schema::dropIfExists('report_schedules');
    }
};
