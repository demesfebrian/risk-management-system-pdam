<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('risk_kris', function (Blueprint $table) {
            // Kosong berarti Risk Owner yang bertanggung jawab.
            $table->foreignId('responsible_id')->nullable()->after('red_threshold')->constrained('users')->restrictOnDelete();
        });

        Schema::table('risk_treatments', function (Blueprint $table) {
            $table->string('residual_matrix')->nullable()->after('residual_basis');
        });
    }

    public function down(): void
    {
        Schema::table('risk_treatments', function (Blueprint $table) {
            $table->dropColumn('residual_matrix');
        });

        Schema::table('risk_kris', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsible_id');
        });
    }
};
