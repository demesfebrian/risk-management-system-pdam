<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-RA-01..05, FR-RR-08: satu penilaian per risiko per periode, sehingga riwayat skor terbentuk per periode.
        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_id')->constrained()->restrictOnDelete();
            $table->foreignId('risk_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('risk_matrix_id')->constrained('risk_matrices')->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            // BR-02: alasan khusus bila skor residual lebih tinggi dari inheren.
            $table->text('residual_increase_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['risk_id', 'risk_period_id']);
        });

        // Nama dan warna level disalin saat dinilai karena level matriks dapat diubah Risk Admin setelahnya.
        Schema::create('risk_assessment_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_assessment_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedTinyInteger('likelihood');
            $table->unsignedTinyInteger('impact');
            $table->unsignedSmallInteger('score');
            $table->string('level_name', 50);
            $table->string('level_color', 7);
            $table->text('justification');
            $table->timestamps();

            $table->unique(['risk_assessment_id', 'type']);
            $table->index(['type', 'score']);
        });

        // FR-RA-02: kontrol yang ada dan efektivitasnya; pustaka kontrol (FR-MD-06) menyusul.
        Schema::create('risk_controls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_assessment_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20);
            $table->string('effectiveness', 20);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('position');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_controls');
        Schema::dropIfExists('risk_assessment_scores');
        Schema::dropIfExists('risk_assessments');
    }
};
