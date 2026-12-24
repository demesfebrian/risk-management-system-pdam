<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Boleh kosong agar update progres lama tetap dapat dibuka dan tidak diisi tebakan.
        Schema::table('treatment_progress_updates', function (Blueprint $table): void {
            $table->text('realization')->nullable()->after('note');
            $table->text('obstacles')->nullable()->after('realization');
            $table->text('follow_up')->nullable()->after('obstacles');
        });

        Schema::create('team_reports', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('draft');
            $table->text('decisions')->nullable();
            $table->json('risk_decisions')->nullable();
            $table->text('program_achievements')->nullable();
            $table->text('maturity_result')->nullable();
            $table->text('recommendation_followup')->nullable();
            $table->text('appetite_proposal')->nullable();
            $table->json('content')->nullable();
            $table->string('disk', 50)->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('xlsx_path')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['type', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_reports');
        Schema::table('treatment_progress_updates', fn (Blueprint $table) => $table->dropColumn(['realization', 'obstacles', 'follow_up']));
    }
};
