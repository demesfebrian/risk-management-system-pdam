<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Besaran dibaca dari sel matriks, bukan dihitung. Matriks lama diisi dengan hasil perkalian
        // agar penilaian yang sudah ada tetap dapat ditelusuri dan satu jalur pembacaan berlaku untuk semua.
        Schema::create('risk_matrix_cells', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_matrix_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('likelihood');
            $table->unsignedTinyInteger('impact');
            $table->unsignedSmallInteger('score');
            $table->unique(['risk_matrix_id', 'likelihood', 'impact']);
        });

        // Ukuran dampak per kategori (kode kategori dipakai agar tetap berlaku saat taksonomi berganti).
        Schema::create('risk_matrix_category_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_matrix_id')->constrained()->cascadeOnDelete();
            $table->string('category_code', 20);
            $table->unsignedTinyInteger('impact');
            $table->text('description');
            $table->unique(['risk_matrix_id', 'category_code', 'impact'], 'matrix_category_impact_unique');
        });

        foreach (DB::table('risk_matrices')->get(['id', 'likelihood_size', 'impact_size']) as $matrix) {
            $rows = [];
            for ($likelihood = 1; $likelihood <= $matrix->likelihood_size; $likelihood++) {
                for ($impact = 1; $impact <= $matrix->impact_size; $impact++) {
                    $rows[] = ['risk_matrix_id' => $matrix->id, 'likelihood' => $likelihood, 'impact' => $impact, 'score' => $likelihood * $impact];
                }
            }
            DB::table('risk_matrix_cells')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_matrix_category_criteria');
        Schema::dropIfExists('risk_matrix_cells');
    }
};
