<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-LE-03: jenis kejadian dikelola Risk Admin.
        Schema::create('incident_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('description', 1000)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('incident_code_sequences', function (Blueprint $table) {
            $table->foreignId('org_unit_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number');

            $table->primary(['org_unit_id', 'year']);
        });

        // FR-LE-01, FR-LE-02, FR-LE-04.
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title');
            $table->text('description');
            $table->text('cause');
            $table->foreignId('org_unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('incident_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('risk_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('risk_id')->nullable()->constrained()->nullOnDelete();
            $table->date('occurred_at');
            $table->date('discovered_at');
            $table->decimal('potential_loss', 18, 2)->default(0);
            $table->decimal('actual_loss', 18, 2)->default(0);
            $table->decimal('recovery_amount', 18, 2)->default(0);
            // Disimpan agar ambang eskalasi dan laporan dapat menyaring tanpa menghitung ulang.
            $table->decimal('net_loss', 18, 2)->default(0);
            $table->foreignId('verifier_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->date('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('closing_note')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['org_unit_id', 'occurred_at']);
        });

        // FR-LE-05.
        Schema::create('incident_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->text('description');
            $table->foreignId('pic_id')->constrained('users')->restrictOnDelete();
            $table->date('due_date');
            $table->date('completed_at')->nullable();
            $table->text('completion_note')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_actions');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('incident_code_sequences');
        Schema::dropIfExists('incident_types');
    }
};
