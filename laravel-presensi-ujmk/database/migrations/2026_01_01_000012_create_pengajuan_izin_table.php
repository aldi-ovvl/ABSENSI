<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_izin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')
                ->constrained('mahasiswa')
                ->restrictOnDelete();
            $table->foreignId('sesi_presensi_id')
                ->nullable()
                ->constrained('sesi_presensi')
                ->nullOnDelete();
            $table->foreignId('kelas_mata_kuliah_id')
                ->nullable()
                ->constrained('kelas_mata_kuliah')
                ->nullOnDelete();
            $table->enum('jenis', ['izin', 'sakit'])->index();
            $table->date('tanggal_mulai')->index();
            $table->date('tanggal_selesai')->nullable();
            $table->text('alasan');

            // Kolom persiapan unggah bukti izin untuk tahap berikutnya (belum diaktifkan)
            $table->string('bukti_path', 255)->nullable();
            $table->string('bukti_nama_asli', 180)->nullable();
            $table->string('bukti_mime', 100)->nullable();
            $table->unsignedInteger('bukti_ukuran_kb')->nullable();

            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])
                ->default('menunggu')
                ->index();
            $table->foreignId('ditinjau_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('ditinjau_pada')->nullable();
            $table->text('catatan_peninjau')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izin');
    }
};
