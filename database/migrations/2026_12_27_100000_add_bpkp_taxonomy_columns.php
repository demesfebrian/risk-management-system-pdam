<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Toleransi menurut Buku Pedoman v8 berupa uraian dalam satuan sasaran, bukan batas skor.
        // Kolom angka lama tetap disimpan sebagai riwayat dan tidak dipakai lagi.
        Schema::table('risk_categories', function (Blueprint $table) {
            $table->text('tolerance_description')->nullable()->after('tolerance');
        });

        Schema::create('process_areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->text('scope')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Boleh kosong agar risiko lama tetap utuh; formulir risiko baru mewajibkannya.
        Schema::table('risks', function (Blueprint $table) {
            $table->foreignId('process_area_id')->nullable()->after('risk_category_id')->constrained('process_areas')->restrictOnDelete();
        });

        // C = dapat dikendalikan, UC = tidak dapat dikendalikan.
        Schema::table('risk_causes', function (Blueprint $table) {
            $table->string('controllability', 2)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('risk_causes', function (Blueprint $table) {
            $table->dropColumn('controllability');
        });
        Schema::table('risks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('process_area_id');
        });
        Schema::dropIfExists('process_areas');
        Schema::table('risk_categories', function (Blueprint $table) {
            $table->dropColumn('tolerance_description');
        });
    }
};
