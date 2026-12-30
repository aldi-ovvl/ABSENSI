<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_perpanjangan_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_presensi_id')
                ->constrained('sesi_presensi')
                ->restrictOnDelete();
            $table->dateTime('waktu_tutup_sebelum');
            $table->dateTime('waktu_tutup_sesudah');
            $table->unsignedSmallInteger('tambah_menit');
            $table->string('catatan', 255)->nullable();
            $table->foreignId('diperpanjang_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('diperpanjang_pada')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_perpanjangan_logs');
    }
};
