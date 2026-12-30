<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\JadwalPerkuliahan;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PengajuanIzin;
use App\Models\PengaturanSistem;
use App\Models\PesertaKelas;
use App\Models\Presensi;
use App\Models\ProgramStudi;
use App\Models\SesiPresensi;
use App\Models\User;
use Illuminate\Database\Seeder;

class AcademicSeeder extends Seeder
{
    public function run(): void
    {
        $prodiTi = ProgramStudi::query()->where('kode', 'TI')->firstOrFail();
        $kelasTi24 = Kelas::query()->where('kode', 'TI-24-A')->firstOrFail();
        $admin = User::query()->where('username', 'admin')->first();

        $mkDefs = [
            ['kode' => 'MPPL', 'nama' => 'Manajemen Proyek PL', 'sks' => 3, 'nidn' => '0801018501', 'hari' => 'Sabtu', 'mulai' => '08:00:00', 'selesai' => '10:30:00', 'ruangan' => 'Lab R.201'],
            ['kode' => 'BD', 'nama' => 'Basis Data', 'sks' => 3, 'nidn' => '0802028602', 'hari' => 'Selasa', 'mulai' => '10:00:00', 'selesai' => '12:30:00', 'ruangan' => 'Lab R.104'],
            ['kode' => 'PW', 'nama' => 'Pemrograman Web', 'sks' => 3, 'nidn' => '0803038703', 'hari' => 'Rabu', 'mulai' => '13:00:00', 'selesai' => '15:30:00', 'ruangan' => 'Lab R.205'],
        ];

        $mahasiswaList = Mahasiswa::query()->where('kelas_id', $kelasTi24->id)->orderBy('nim')->get();

        foreach ($mkDefs as $idx => $def) {
            $mk = MataKuliah::query()->updateOrCreate(
                ['kode' => $def['kode']],
                [
                    'program_studi_id' => $prodiTi->id,
                    'nama' => $def['nama'],
                    'sks' => $def['sks'],
                    'semester_rekomendasi' => 5,
                    'is_active' => true,
                ]
            );

            $dosen = Dosen::query()->where('nidn', $def['nidn'])->firstOrFail();

            $kmk = KelasMataKuliah::query()->updateOrCreate(
                [
                    'kelas_id' => $kelasTi24->id,
                    'mata_kuliah_id' => $mk->id,
                    'tahun_ajaran' => '2026/2027',
                    'semester' => 'ganjil',
                ],
                [
                    'dosen_id' => $dosen->id,
                    'is_active' => true,
                ]
            );

            foreach ($mahasiswaList as $mhs) {
                PesertaKelas::query()->updateOrCreate(
                    [
                        'kelas_mata_kuliah_id' => $kmk->id,
                        'mahasiswa_id' => $mhs->id,
                    ],
                    [
                        'status' => 'aktif',
                        'tanggal_daftar' => '2026-09-01',
                    ]
                );
            }

            $jadwal = JadwalPerkuliahan::query()->updateOrCreate(
                [
                    'kelas_mata_kuliah_id' => $kmk->id,
                    'hari' => $def['hari'],
                    'jam_mulai' => $def['mulai'],
                ],
                [
                    'jam_selesai' => $def['selesai'],
                    'ruangan' => $def['ruangan'],
                    'gedung' => 'Gedung Fakultas Teknik',
                    'radius_meter' => 100,
                    'is_active' => true,
                ]
            );

            // Contoh sesi tertutup pertemuan 1 agar dashboard menampilkan data riil
            $sesi = SesiPresensi::query()->updateOrCreate(
                [
                    'jadwal_perkuliahan_id' => $jadwal->id,
                    'pertemuan_ke' => 1,
                ],
                [
                    'dosen_id' => $dosen->id,
                    'tanggal' => now()->subDays(7 - $idx)->toDateString(),
                    'kode_sesi' => 'UJMK'.$def['kode'].'1',
                    'materi' => 'Pengantar '.$def['nama'],
                    'waktu_buka' => now()->subDays(7 - $idx)->setTime(8, 0),
                    'waktu_tutup' => now()->subDays(7 - $idx)->setTime(9, 30),
                    'status' => 'ditutup',
                    'wajib_gps' => false,
                ]
            );

            foreach ($mahasiswaList as $mIdx => $mhs) {
                $status = ($idx === 0 && $mIdx === 2) ? 'I' : 'H';

                Presensi::query()->updateOrCreate(
                    [
                        'sesi_presensi_id' => $sesi->id,
                        'mahasiswa_id' => $mhs->id,
                    ],
                    [
                        'status' => $status,
                        'metode' => $status === 'I' ? 'izin' : 'kode',
                        'waktu_presensi' => $status === 'H' ? now()->subDays(7 - $idx)->setTime(8, 5 + $mIdx) : null,
                    ]
                );
            }

            // Contoh 1 sesi dibuka pada mata kuliah pertama (MPPL)
            if ($idx === 0) {
                $sesiAktif = SesiPresensi::query()->updateOrCreate(
                    [
                        'jadwal_perkuliahan_id' => $jadwal->id,
                        'pertemuan_ke' => 2,
                    ],
                    [
                        'dosen_id' => $dosen->id,
                        'tanggal' => now()->toDateString(),
                        'kode_sesi' => '7KQ2M9',
                        'materi' => 'Perencanaan Ruang Lingkup Proyek',
                        'waktu_buka' => now()->subMinutes(5),
                        'waktu_tutup' => now()->addMinutes(45),
                        'status' => 'dibuka',
                        'wajib_gps' => false,
                    ]
                );

                // 1 contoh pengajuan izin awal untuk pengujian relasi
                if ($mahasiswaList->isNotEmpty()) {
                    PengajuanIzin::query()->firstOrCreate(
                        [
                            'mahasiswa_id' => $mahasiswaList->first()->id,
                            'sesi_presensi_id' => $sesiAktif->id,
                        ],
                        [
                            'kelas_mata_kuliah_id' => $kmk->id,
                            'jenis' => 'izin',
                            'tanggal_mulai' => now()->toDateString(),
                            'alasan' => 'Contoh pengajuan izin untuk verifikasi relasi database.',
                            'status' => 'menunggu',
                        ]
                    );
                }
            }
        }

        // Pengaturan sistem awal
        $settings = [
            ['kunci' => 'nama_institusi', 'nilai' => 'Universitas UJMK', 'tipe' => 'string', 'grup' => 'umum', 'keterangan' => 'Nama resmi institusi'],
            ['kunci' => 'tahun_ajaran_aktif', 'nilai' => '2026/2027', 'tipe' => 'string', 'grup' => 'akademik', 'keterangan' => 'Tahun ajaran berjalan'],
            ['kunci' => 'semester_aktif', 'nilai' => 'ganjil', 'tipe' => 'string', 'grup' => 'akademik', 'keterangan' => 'Semester berjalan'],
            ['kunci' => 'min_kehadiran_persen', 'nilai' => '75', 'tipe' => 'integer', 'grup' => 'presensi', 'keterangan' => 'Batas minimal kehadiran untuk EWS'],
            ['kunci' => 'fitur_gps_aktif', 'nilai' => 'false', 'tipe' => 'boolean', 'grup' => 'presensi', 'keterangan' => 'Disiapkan untuk tahap pengembangan GPS'],
            ['kunci' => 'radius_gps_default_meter', 'nilai' => '100', 'tipe' => 'integer', 'grup' => 'presensi', 'keterangan' => 'Radius toleransi default GPS (meter)'],
        ];

        foreach ($settings as $setting) {
            PengaturanSistem::query()->updateOrCreate(
                ['kunci' => $setting['kunci']],
                [...$setting, 'updated_by' => $admin?->id]
            );
        }
    }
}
