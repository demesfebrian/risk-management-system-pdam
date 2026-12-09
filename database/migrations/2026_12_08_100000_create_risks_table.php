<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-RR-01: kode berformat KODEUNIT-TAHUN-URUT; nomor urut per unit per tahun identifikasi.
        Schema::create('risk_code_sequences', function (Blueprint $table) {
            $table->foreignId('org_unit_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number');
            $table->primary(['org_unit_id', 'year']);
        });

        Schema::create('risks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('org_unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('risk_category_id')->constrained()->restrictOnDelete();
            // FR-RR-01 "sasaran terkait": teks bebas sampai master sasaran/KPI (FR-RR-03) dibangun.
            $table->text('objective')->nullable();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->date('identified_at');
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['org_unit_id', 'status']);
        });

        // FR-RR-02: satu risiko dapat memiliki beberapa penyebab dan dampak.
        foreach (['risk_causes', 'risk_impacts'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('risk_id')->constrained()->cascadeOnDelete();
                $table->text('description');
                $table->unsignedSmallInteger('position');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_impacts');
        Schema::dropIfExists('risk_causes');
        Schema::dropIfExists('risks');
        Schema::dropIfExists('risk_code_sequences');
    }
};
