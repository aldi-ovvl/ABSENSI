<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas_mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')
                ->constrained('kelas')
                ->restrictOnDelete();
            $table->foreignId('mata_kuliah_id')
                ->constrained('mata_kuliah')
                ->restrictOnDelete();
            $table->foreignId('dosen_id')
                ->constrained('dosen')
                ->restrictOnDelete();
            $table->string('tahun_ajaran', 20)->index();
            $table->enum('semester', ['ganjil', 'genap', 'pendek'])->default('ganjil');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['kelas_id', 'mata_kuliah_id', 'tahun_ajaran', 'semester'],
                'uq_kelas_mk_periode'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_mata_kuliah');
    }
};
