<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_perkuliahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_mata_kuliah_id')
                ->constrained('kelas_mata_kuliah')
                ->cascadeOnDelete();
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])->index();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('ruangan', 60)->nullable();
            $table->string('gedung', 80)->nullable();

            // Kolom persiapan GPS untuk tahap berikutnya (belum diaktifkan)
            $table->decimal('lokasi_latitude', 10, 7)->nullable();
            $table->decimal('lokasi_longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_meter')->nullable()->default(100);

            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_perkuliahan');
    }
};
