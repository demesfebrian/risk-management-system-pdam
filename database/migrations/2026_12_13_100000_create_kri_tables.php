<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-KRI-01: pustaka KRI yang dikelola Risk Admin, termasuk templat default PDAM.
        Schema::create('kris', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit', 30);
            $table->string('frequency', 20);
            $table->string('direction', 20);
            $table->string('source')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // FR-KRI-01, FR-KRI-02: KRI yang dipasang ke risiko beserta ambang batasnya, disetujui Risk Owner.
        Schema::create('risk_kris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_id')->constrained()->restrictOnDelete();
            $table->foreignId('kri_id')->constrained()->restrictOnDelete();
            $table->decimal('yellow_threshold', 18, 4)->nullable();
            $table->decimal('red_threshold', 18, 4)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['risk_id', 'kri_id']);
        });

        // FR-KRI-03: satu nilai per periode sesuai frekuensi KRI. Status warna disimpan saat nilai dicatat,
        // sehingga riwayat tetap mencerminkan ambang yang berlaku pada waktu itu.
        Schema::create('kri_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_kri_id')->constrained()->restrictOnDelete();
            $table->date('period_start');
            $table->decimal('value', 18, 4);
            $table->string('status', 20)->index();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['risk_kri_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kri_values');
        Schema::dropIfExists('risk_kris');
        Schema::dropIfExists('kris');
    }
};
