<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_perkuliahan_id')
                ->constrained('jadwal_perkuliahan')
                ->restrictOnDelete();
            $table->foreignId('dosen_id')
                ->constrained('dosen')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('pertemuan_ke');
            $table->date('tanggal')->index();
            $table->string('kode_sesi', 12)->unique();
            $table->string('materi', 255)->nullable();
            $table->dateTime('waktu_buka');
            $table->dateTime('waktu_tutup');
            $table->enum('status', ['terjadwal', 'dibuka', 'ditutup', 'dibatalkan'])
                ->default('terjadwal')
                ->index();

            // Kolom persiapan GPS sesi untuk tahap berikutnya (belum diaktifkan)
            $table->boolean('wajib_gps')->default(false);
            $table->decimal('latitude_sesi', 10, 7)->nullable();
            $table->decimal('longitude_sesi', 10, 7)->nullable();
            $table->unsignedInteger('radius_meter')->nullable();

            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['jadwal_perkuliahan_id', 'pertemuan_ke'],
                'uq_jadwal_pertemuan'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_presensi');
    }
};
