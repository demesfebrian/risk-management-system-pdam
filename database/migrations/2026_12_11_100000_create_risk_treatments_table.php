<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-RT-01, FR-RT-02: satu baris per rencana aksi; satu risiko dapat memiliki beberapa rencana.
        Schema::create('risk_treatments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_id')->constrained()->restrictOnDelete();
            $table->string('response', 20);
            $table->text('action_plan');
            $table->foreignId('pic_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('budget', 15, 2)->nullable();
            $table->text('expected_output')->nullable();
            // Salinan progres terakhir yang sudah diverifikasi Risk Owner, untuk filter status FR-RT-04 tanpa subquery.
            $table->unsignedTinyInteger('progress')->default(0);
            $table->date('completed_at')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'due_date']);
        });

        // FR-RT-03: setiap update progres diverifikasi Risk Owner; bukti disimpan sebagai lampiran polimorfik.
        Schema::create('treatment_progress_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_treatment_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('progress');
            $table->text('note');
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        // FR-RT-06: tenggat lama disalin agar riwayat perpanjangan tetap terbaca setelah tenggat diperbarui.
        Schema::create('treatment_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_treatment_id')->constrained()->restrictOnDelete();
            $table->date('previous_due_date');
            $table->date('requested_due_date');
            $table->text('reason');
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_extensions');
        Schema::dropIfExists('treatment_progress_updates');
        Schema::dropIfExists('risk_treatments');
    }
};
