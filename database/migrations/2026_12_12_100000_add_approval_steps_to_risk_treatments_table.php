<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    // FR-RT-07: risk acceptance di atas appetite disetujui Risk Owner lalu Direksi.
    public function up(): void
    {
        Schema::table('risk_treatments', function (Blueprint $table) {
            $table->unsignedTinyInteger('approval_steps')->default(1)->after('status');
            $table->unsignedTinyInteger('approval_step')->default(1)->after('approval_steps');
        });
    }

    public function down(): void
    {
        Schema::table('risk_treatments', function (Blueprint $table) {
            $table->dropColumn(['approval_steps', 'approval_step']);
        });
    }
};
