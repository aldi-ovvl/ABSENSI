<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $defaults = [
            [
                'kunci' => 'fitur_gps_aktif',
                'nilai' => 'false',
                'tipe' => 'boolean',
                'grup' => 'presensi',
                'keterangan' => 'Aktifkan validasi lokasi GPS saat mahasiswa presensi dengan kode sesi',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'radius_gps_default_meter',
                'nilai' => '100',
                'tipe' => 'integer',
                'grup' => 'presensi',
                'keterangan' => 'Radius lokasi GPS kampus yang diizinkan (meter)',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'gps_campus_latitude',
                'nilai' => null,
                'tipe' => 'float',
                'grup' => 'presensi',
                'keterangan' => 'Latitude titik koordinat kampus (-90 sampai 90)',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'gps_campus_longitude',
                'nilai' => null,
                'tipe' => 'float',
                'grup' => 'presensi',
                'keterangan' => 'Longitude titik koordinat kampus (-180 sampai 180)',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('pengaturan_sistem')->insertOrIgnore($defaults);
    }

    public function down(): void
    {
        DB::table('pengaturan_sistem')
            ->whereIn('kunci', ['gps_campus_latitude', 'gps_campus_longitude'])
            ->delete();
    }
};
