<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi_koreksi_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presensi_id')
                ->constrained('presensi')
                ->restrictOnDelete();
            $table->foreignId('sesi_presensi_id')
                ->constrained('sesi_presensi')
                ->restrictOnDelete();
            $table->foreignId('mahasiswa_id')
                ->constrained('mahasiswa')
                ->restrictOnDelete();
            $table->enum('status_sebelum', ['H', 'I', 'S', 'A'])->nullable();
            $table->enum('status_sesudah', ['H', 'I', 'S', 'A']);
            $table->string('metode_sebelum', 20)->nullable();
            $table->string('metode_sesudah', 20);
            $table->text('alasan');
            $table->foreignId('dikoreksi_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('dikoreksi_pada')->index();
            $table->timestamps();

            $table->index(['sesi_presensi_id', 'mahasiswa_id'], 'idx_koreksi_sesi_mhs');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi_koreksi_logs');
    }
};
