<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-MD-03, FR-MD-04: ukuran matriks ditetapkan saat dibuat; untuk ukuran lain dibuat matriks baru.
        Schema::create('risk_matrices', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedTinyInteger('likelihood_size');
            $table->unsignedTinyInteger('impact_size');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('risk_matrix_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_matrix_id')->constrained()->cascadeOnDelete();
            $table->string('axis', 20);
            $table->unsignedTinyInteger('value');
            $table->string('label', 100);
            // Kemungkinan: kriteria frekuensi/probabilitas. Dampak: kriteria non-finansial.
            $table->text('description')->nullable();
            $table->text('financial_criteria')->nullable();
            $table->unique(['risk_matrix_id', 'axis', 'value']);
        });

        Schema::create('risk_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_matrix_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->unsignedSmallInteger('min_score');
            $table->unsignedSmallInteger('max_score');
            $table->char('color', 7);
            $table->unique(['risk_matrix_id', 'min_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_levels');
        Schema::dropIfExists('risk_matrix_scales');
        Schema::dropIfExists('risk_matrices');
    }
};
