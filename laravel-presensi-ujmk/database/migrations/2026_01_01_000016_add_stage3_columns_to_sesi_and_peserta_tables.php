<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peserta_kelas', function (Blueprint $table) {
            $table->dateTime('waktu_daftar')->nullable()->after('tanggal_daftar')->index();
        });

        Schema::table('sesi_presensi', function (Blueprint $table) {
            $table->foreignId('kelas_id')
                ->nullable()
                ->after('jadwal_perkuliahan_id')
                ->constrained('kelas')
                ->restrictOnDelete();

            $table->string('kode_sesi', 12)->nullable()->change();
            $table->string('kode_sesi_hash', 64)->nullable()->unique()->after('kode_sesi');
            $table->text('kode_sesi_encrypted')->nullable()->after('kode_sesi_hash');
            $table->dateTime('waktu_ditutup_aktual')->nullable()->after('waktu_tutup');
            $table->boolean('ditutup_otomatis')->default(false)->after('waktu_ditutup_aktual');
            $table->foreignId('ditutup_oleh')
                ->nullable()
                ->after('ditutup_otomatis')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['kelas_id', 'status'], 'idx_sesi_kelas_status');
            $table->index(['status', 'waktu_tutup'], 'idx_sesi_status_tutup');
        });
    }

    public function down(): void
    {
        Schema::table('sesi_presensi', function (Blueprint $table) {
            $table->dropIndex('idx_sesi_kelas_status');
            $table->dropIndex('idx_sesi_status_tutup');
            $table->dropConstrainedForeignId('ditutup_oleh');
            $table->dropColumn([
                'ditutup_otomatis',
                'waktu_ditutup_aktual',
                'kode_sesi_encrypted',
                'kode_sesi_hash',
            ]);
            $table->string('kode_sesi', 12)->nullable(false)->change();
            $table->dropConstrainedForeignId('kelas_id');
        });

        Schema::table('peserta_kelas', function (Blueprint $table) {
            $table->dropIndex(['waktu_daftar']);
            $table->dropColumn('waktu_daftar');
        });
    }
};
