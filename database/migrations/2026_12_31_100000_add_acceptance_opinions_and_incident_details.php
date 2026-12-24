<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    // Semua kolom boleh kosong agar penerimaan risiko dan insiden lama tetap dapat dibuka.
    public function up(): void
    {
        Schema::create('risk_acceptance_opinions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('risk_treatment_id')->constrained()->cascadeOnDelete();
            $table->text('opinion');
            $table->string('capacity', 20);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        Schema::table('risk_treatments', function (Blueprint $table): void {
            $table->text('options_considered')->nullable()->after('valid_until');
            $table->text('ongoing_controls')->nullable()->after('options_considered');
            $table->text('monitored_kris')->nullable()->after('ongoing_controls');
            $table->unsignedSmallInteger('residual_score')->nullable()->after('monitored_kris');
            $table->string('residual_level', 50)->nullable()->after('residual_score');
            $table->string('residual_basis')->nullable()->after('residual_level');
            $table->foreignId('opinion_id')->nullable()->after('approval_step')->constrained('risk_acceptance_opinions')->nullOnDelete();
        });

        Schema::table('incidents', function (Blueprint $table): void {
            $table->string('location')->nullable()->after('cause');
            $table->text('immediate_action')->nullable()->after('location');
            $table->decimal('disruption_hours', 8, 2)->nullable()->after('immediate_action');
            $table->unsignedInteger('affected_customers')->nullable()->after('disruption_hours');
        });
    }

    public function down(): void
    {
        Schema::table('incidents', fn (Blueprint $table) => $table->dropColumn(['location', 'immediate_action', 'disruption_hours', 'affected_customers']));
        Schema::table('risk_treatments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('opinion_id');
            $table->dropColumn(['options_considered', 'ongoing_controls', 'monitored_kris', 'residual_score', 'residual_level', 'residual_basis']);
        });
        Schema::dropIfExists('risk_acceptance_opinions');
    }
};
