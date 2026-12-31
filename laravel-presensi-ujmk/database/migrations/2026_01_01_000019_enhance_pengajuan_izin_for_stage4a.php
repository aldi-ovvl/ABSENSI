<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_izin', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan_izin', 'bukti_disk')) {
                $table->string('bukti_disk', 40)
                    ->default('private')
                    ->after('bukti_path');
            }

            if (! Schema::hasColumn('pengajuan_izin', 'active_lock_key')) {
                $table->string('active_lock_key', 80)
                    ->nullable()
                    ->after('status');
                $table->unique('active_lock_key', 'uq_pengajuan_izin_active_sesi_mhs');
            }

            $table->index(['mahasiswa_id', 'status'], 'idx_pengajuan_mhs_status');
            $table->index(['kelas_mata_kuliah_id', 'status'], 'idx_pengajuan_kmk_status');
            $table->index(['sesi_presensi_id', 'mahasiswa_id', 'status'], 'idx_pengajuan_sesi_mhs_status');
        });

        // Isi active_lock_key untuk data lama yang masih aktif (menunggu/disetujui)
        $activeRows = DB::table('pengajuan_izin')
            ->select('id', 'sesi_presensi_id', 'mahasiswa_id')
            ->whereNull('deleted_at')
            ->whereNull('active_lock_key')
            ->whereNotNull('sesi_presensi_id')
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->get();

        foreach ($activeRows as $row) {
            $lockKey = $row->sesi_presensi_id.':'.$row->mahasiswa_id;
            $exists = DB::table('pengajuan_izin')
                ->where('active_lock_key', $lockKey)
                ->exists();

            if (! $exists) {
                DB::table('pengajuan_izin')
                    ->where('id', $row->id)
                    ->update(['active_lock_key' => $lockKey]);
            }
        }

        if (Schema::hasTable('presensi_koreksi_logs') && ! Schema::hasColumn('presensi_koreksi_logs', 'pengajuan_izin_id')) {
            Schema::table('presensi_koreksi_logs', function (Blueprint $table) {
                $table->foreignId('pengajuan_izin_id')
                    ->nullable()
                    ->after('mahasiswa_id')
                    ->constrained('pengajuan_izin')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('presensi_koreksi_logs') && Schema::hasColumn('presensi_koreksi_logs', 'pengajuan_izin_id')) {
            Schema::table('presensi_koreksi_logs', function (Blueprint $table) {
                $table->dropConstrainedForeignId('pengajuan_izin_id');
            });
        }

        Schema::table('pengajuan_izin', function (Blueprint $table) {
            $table->dropIndex('idx_pengajuan_mhs_status');
            $table->dropIndex('idx_pengajuan_kmk_status');
            $table->dropIndex('idx_pengajuan_sesi_mhs_status');

            if (Schema::hasColumn('pengajuan_izin', 'active_lock_key')) {
                $table->dropUnique('uq_pengajuan_izin_active_sesi_mhs');
                $table->dropColumn('active_lock_key');
            }

            if (Schema::hasColumn('pengajuan_izin', 'bukti_disk')) {
                $table->dropColumn('bukti_disk');
            }
        });
    }
};
