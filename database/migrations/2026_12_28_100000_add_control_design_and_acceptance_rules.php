<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // A = pengendalian ada, T = tidak ada. Null pada pengendalian lama berarti "desain belum diisi".
        Schema::table('risk_controls', function (Blueprint $table): void {
            $table->string('design', 1)->nullable()->after('type');
        });

        Schema::table('risk_categories', function (Blueprint $table): void {
            $table->boolean('allows_acceptance')->default(true)->after('tolerance_description');
        });

        Schema::table('risks', function (Blueprint $table): void {
            $table->boolean('public_health')->default(false)->after('process_area_id');
        });

        Schema::table('risk_treatments', function (Blueprint $table): void {
            $table->date('valid_until')->nullable()->after('expected_output');
        });

        // Usulan Buku Pedoman v8 Tabel 64: Terima tidak boleh untuk Kepatuhan, Legal/Hukum, Fraud/Korupsi, dan K3.
        DB::table('risk_categories')->whereNull('parent_id')->whereIn('code', ['KPT', 'HKM', 'FRD', 'K3'])->update(['allows_acceptance' => false]);
    }

    public function down(): void
    {
        Schema::table('risk_treatments', fn (Blueprint $table) => $table->dropColumn('valid_until'));
        Schema::table('risks', fn (Blueprint $table) => $table->dropColumn('public_health'));
        Schema::table('risk_categories', fn (Blueprint $table) => $table->dropColumn('allows_acceptance'));
        Schema::table('risk_controls', fn (Blueprint $table) => $table->dropColumn('design'));
    }
};
