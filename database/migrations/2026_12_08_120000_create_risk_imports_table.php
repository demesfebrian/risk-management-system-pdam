<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-RR-05: baris yang sudah lolos validasi disimpan di sini lalu diproses queue worker dalam satu transaksi.
        // IP dan user agent pengunggah ikut disimpan agar audit trail risiko yang dibuat di queue tetap lengkap.
        Schema::create('risk_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('original_name');
            $table->string('status', 20);
            $table->unsignedInteger('row_count');
            $table->longText('payload')->nullable();
            $table->json('created_codes')->nullable();
            $table->string('error', 1000)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_imports');
    }
};
