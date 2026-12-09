<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-MD-06: templat yang disalin ke form saat input; data risiko dan penilaian tidak menunjuk ke templat.
        Schema::create('risk_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('risk_category_id')->nullable()->constrained('risk_categories')->nullOnDelete();
            $table->json('causes');
            $table->json('impacts');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('control_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('type', 20);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('control_templates');
        Schema::dropIfExists('risk_templates');
    }
};
