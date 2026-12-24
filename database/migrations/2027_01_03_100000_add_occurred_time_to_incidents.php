<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            // Disimpan sebagai teks HH:MM: kolom TIME mengembalikan detik, sehingga simpan ulang tercatat sebagai perubahan di audit trail.
            $table->string('occurred_time', 5)->nullable()->after('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropColumn('occurred_time');
        });
    }
};
