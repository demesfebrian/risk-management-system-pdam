<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('risks', function (Blueprint $table): void {
            $table->boolean('needs_reassessment')->default(false)->index()->after('public_health');
        });

        // Nilai lama disimpan per pemindahan agar dapat dikembalikan tanpa membongkar audit trail.
        Schema::create('risk_migration_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('applied_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('undone_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('undone_at')->nullable();
            $table->timestamps();
        });

        Schema::create('risk_migration_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('risk_migration_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('risk_id')->constrained()->cascadeOnDelete();
            $table->foreignId('old_category_id')->constrained('risk_categories')->restrictOnDelete();
            $table->foreignId('new_category_id')->constrained('risk_categories')->restrictOnDelete();
            $table->foreignId('old_process_area_id')->nullable()->constrained('process_areas')->restrictOnDelete();
            $table->foreignId('new_process_area_id')->nullable()->constrained('process_areas')->restrictOnDelete();
            // Null: hanya ditandai perlu dinilai ulang, kategorinya belum diperiksa pemilik risiko.
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->boolean('flagged')->default(false);
            $table->unique(['risk_migration_batch_id', 'risk_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_migration_items');
        Schema::dropIfExists('risk_migration_batches');
        Schema::table('risks', function (Blueprint $table): void {
            $table->dropIndex(['needs_reassessment']);
            $table->dropColumn('needs_reassessment');
        });
    }
};
