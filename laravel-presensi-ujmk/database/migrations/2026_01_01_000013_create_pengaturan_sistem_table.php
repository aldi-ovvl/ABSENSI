<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_sistem', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 80)->unique();
            $table->text('nilai')->nullable();
            $table->enum('tipe', ['string', 'integer', 'boolean', 'float', 'json'])->default('string');
            $table->string('grup', 50)->default('umum')->index();
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_sistem');
    }
};
