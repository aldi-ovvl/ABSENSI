<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peserta_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_mata_kuliah_id')
                ->constrained('kelas_mata_kuliah')
                ->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')
                ->constrained('mahasiswa')
                ->restrictOnDelete();
            $table->enum('status', ['aktif', 'mengulang', 'keluar'])->default('aktif')->index();
            $table->date('tanggal_daftar')->nullable();
            $table->timestamps();

            $table->unique(
                ['kelas_mata_kuliah_id', 'mahasiswa_id'],
                'uq_peserta_kelas_mhs'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peserta_kelas');
    }
};
