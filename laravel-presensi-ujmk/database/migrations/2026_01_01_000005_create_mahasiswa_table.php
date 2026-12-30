<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('program_studi_id')
                ->constrained('program_studi')
                ->restrictOnDelete();
            $table->foreignId('kelas_id')
                ->nullable()
                ->constrained('kelas')
                ->nullOnDelete();
            $table->string('nim', 30)->unique();
            $table->string('nama_lengkap', 150);
            $table->string('email', 150)->nullable();
            $table->string('no_hp', 25)->nullable();
            $table->unsignedSmallInteger('angkatan')->index();
            $table->unsignedTinyInteger('semester')->default(1);
            $table->enum('status', ['aktif', 'cuti', 'lulus', 'nonaktif'])->default('aktif')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa');
    }
};
