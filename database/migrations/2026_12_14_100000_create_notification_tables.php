<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // FR-NT-01: format tabel bawaan notifikasi Laravel (channel database).
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        // Penanda pengingat yang sudah terkirim; unique key mencegah pengingat yang sama terkirim dua kali.
        Schema::create('sent_reminders', function (Blueprint $table) {
            $table->id();
            $table->string('reminder', 40);
            $table->string('remindable_type', 40);
            $table->unsignedBigInteger('remindable_id');
            $table->string('marker', 60);
            $table->timestamp('sent_at');

            $table->unique(['reminder', 'remindable_type', 'remindable_id', 'marker'], 'sent_reminders_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sent_reminders');
        Schema::dropIfExists('notifications');
    }
};
