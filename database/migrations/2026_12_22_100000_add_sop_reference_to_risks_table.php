<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Tautan opsional ke SOP asal risiko: kode dokumen dan rujukan langkah/baris di register SOP-nya.
        Schema::table('risks', function (Blueprint $table) {
            $table->string('sop_code', 50)->nullable()->after('objective')->index();
            $table->string('sop_reference', 100)->nullable()->after('sop_code');
        });
    }

    public function down(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            $table->dropIndex(['sop_code']);
            $table->dropColumn(['sop_code', 'sop_reference']);
        });
    }
};
