<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_presensi_id')
                ->constrained('sesi_presensi')
                ->restrictOnDelete();
            $table->foreignId('mahasiswa_id')
                ->constrained('mahasiswa')
                ->restrictOnDelete();
            $table->enum('status', ['H', 'I', 'S', 'A'])->default('A')->index();
            $table->enum('metode', ['kode', 'gps', 'manual', 'izin'])->default('kode');
            $table->dateTime('waktu_presensi')->nullable();

            // Kolom persiapan GPS presensi mahasiswa untuk tahap berikutnya
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('akurasi_meter', 8, 2)->nullable();
            $table->decimal('jarak_meter', 8, 2)->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->foreignId('dikoreksi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('dikoreksi_pada')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            // Satu mahasiswa hanya boleh memiliki satu data presensi dalam satu sesi
            $table->unique(
                ['sesi_presensi_id', 'mahasiswa_id'],
                'uq_presensi_sesi_mhs'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};
