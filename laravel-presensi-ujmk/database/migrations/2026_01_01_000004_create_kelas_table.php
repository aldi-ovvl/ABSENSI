<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_studi_id')
                ->constrained('program_studi')
                ->restrictOnDelete();
            $table->string('kode', 30)->unique();
            $table->string('nama', 80);
            $table->unsignedSmallInteger('angkatan')->index();
            $table->unsignedTinyInteger('semester_aktif')->default(1);
            $table->string('tahun_ajaran', 20)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
