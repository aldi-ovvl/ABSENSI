<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_studi_id')
                ->constrained('program_studi')
                ->restrictOnDelete();
            $table->string('kode', 25)->unique();
            $table->string('nama', 150);
            $table->unsignedTinyInteger('sks')->default(3);
            $table->unsignedTinyInteger('semester_rekomendasi')->default(1);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mata_kuliah');
    }
};
