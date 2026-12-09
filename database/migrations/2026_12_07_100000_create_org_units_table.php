<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('org_units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('level', 20);
            $table->foreignId('parent_id')->nullable()->constrained('org_units')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('org_unit_user', function (Blueprint $table) {
            $table->foreignId('org_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['org_unit_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_unit_user');
        Schema::dropIfExists('org_units');
    }
};
