<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-CTX-01: satu konteks per unit per periode (Formulir D.1 Buku Pedoman).
        Schema::create('risk_contexts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('risk_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['org_unit_id', 'risk_period_id']);
        });

        Schema::create('risk_context_objectives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_context_id')->constrained()->restrictOnDelete();
            $table->text('description');
            $table->string('target', 100);
            $table->string('measure_unit', 50)->nullable();
            $table->string('source', 20);
            $table->unsignedSmallInteger('position');
            $table->timestamps();
        });

        Schema::create('risk_context_stakeholders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_context_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('type', 20);
            $table->text('relationship');
            $table->unsignedSmallInteger('position');
            $table->timestamps();
        });

        Schema::create('risk_context_regulations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_context_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->text('provision');
            $table->unsignedSmallInteger('position');
            $table->timestamps();
        });

        // FR-CTX-03: kolom teks objective tetap ada untuk data lama; tautan ini kosong sampai dipilih.
        Schema::table('risks', function (Blueprint $table) {
            $table->foreignId('risk_context_objective_id')->nullable()->after('objective')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('risk_context_objective_id');
        });

        Schema::dropIfExists('risk_context_regulations');
        Schema::dropIfExists('risk_context_stakeholders');
        Schema::dropIfExists('risk_context_objectives');
        Schema::dropIfExists('risk_contexts');
    }
};
