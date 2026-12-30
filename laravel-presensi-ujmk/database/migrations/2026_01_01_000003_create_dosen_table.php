<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('program_studi_id')
                ->nullable()
                ->constrained('program_studi')
                ->nullOnDelete();
            $table->string('nidn', 30)->nullable()->unique();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nama_lengkap', 150);
            $table->string('gelar_depan', 30)->nullable();
            $table->string('gelar_belakang', 50)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('no_hp', 25)->nullable();
            $table->enum('status', ['aktif', 'cuti', 'nonaktif'])->default('aktif')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen');
    }
};
