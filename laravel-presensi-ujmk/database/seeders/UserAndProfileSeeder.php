<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserAndProfileSeeder extends Seeder
{
    public function run(): void
    {
        $devPassword = env('SEED_DEFAULT_PASSWORD') ?: 'Ujmk@2026!';
        $hashed = Hash::make($devPassword);

        $prodiTi = ProgramStudi::query()->where('kode', 'TI')->firstOrFail();

        $kelasTi24 = Kelas::query()->updateOrCreate(
            ['kode' => 'TI-24-A'],
            [
                'program_studi_id' => $prodiTi->id,
                'nama' => 'TI 24',
                'angkatan' => 2024,
                'semester_aktif' => 5,
                'tahun_ajaran' => '2026/2027',
                'is_active' => true,
            ]
        );

        // 1. Akun ADMIN
        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin Prodi',
                'email' => 'admin@ujmk.ac.id',
                'password' => $hashed,
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        // 2. Akun DOSEN + Profil Dosen
        $dosenData = [
            ['nidn' => '0801018501', 'nama' => 'Dosen Contoh A', 'email' => 'dosen.a@ujmk.ac.id', 'gelar_belakang' => 'M.Kom.'],
            ['nidn' => '0802028602', 'nama' => 'Dosen Contoh B', 'email' => 'dosen.b@ujmk.ac.id', 'gelar_belakang' => 'M.T.'],
            ['nidn' => '0803038703', 'nama' => 'Dosen Contoh C', 'email' => 'dosen.c@ujmk.ac.id', 'gelar_belakang' => 'M.Cs.'],
        ];

        foreach ($dosenData as $d) {
            $user = User::query()->updateOrCreate(
                ['username' => $d['nidn']],
                [
                    'name' => $d['nama'],
                    'email' => $d['email'],
                    'password' => $hashed,
                    'role' => User::ROLE_DOSEN,
                    'is_active' => true,
                ]
            );

            Dosen::query()->updateOrCreate(
                ['nidn' => $d['nidn']],
                [
                    'user_id' => $user->id,
                    'program_studi_id' => $prodiTi->id,
                    'nama_lengkap' => $d['nama'],
                    'gelar_belakang' => $d['gelar_belakang'],
                    'email' => $d['email'],
                    'status' => 'aktif',
                ]
            );
        }

        // 3. Akun MAHASISWA + Profil Mahasiswa
        $mahasiswaData = [
            ['nim' => '24TI087', 'nama' => 'M. Naufal Ziqri', 'email' => '24ti087@mhs.ujmk.ac.id'],
            ['nim' => '24TI088', 'nama' => 'Mahardi Saputra', 'email' => '24ti088@mhs.ujmk.ac.id'],
            ['nim' => '24TI090', 'nama' => 'Muh. Aldi Maulana', 'email' => '24ti090@mhs.ujmk.ac.id'],
            ['nim' => '24TI091', 'nama' => 'Muh. Hasan Azhari', 'email' => '24ti091@mhs.ujmk.ac.id'],
        ];

        foreach ($mahasiswaData as $m) {
            $user = User::query()->updateOrCreate(
                ['username' => $m['nim']],
                [
                    'name' => $m['nama'],
                    'email' => $m['email'],
                    'password' => $hashed,
                    'role' => User::ROLE_MAHASISWA,
                    'is_active' => true,
                ]
            );

            Mahasiswa::query()->updateOrCreate(
                ['nim' => $m['nim']],
                [
                    'user_id' => $user->id,
                    'program_studi_id' => $prodiTi->id,
                    'kelas_id' => $kelasTi24->id,
                    'nama_lengkap' => $m['nama'],
                    'email' => $m['email'],
                    'angkatan' => 2024,
                    'semester' => 5,
                    'status' => 'aktif',
                ]
            );
        }

        // 4. Akun nonaktif untuk pengujian penolakan login
        User::query()->updateOrCreate(
            ['username' => 'nonaktif01'],
            [
                'name' => 'Akun Nonaktif Uji',
                'email' => 'nonaktif01@mhs.ujmk.ac.id',
                'password' => $hashed,
                'role' => User::ROLE_MAHASISWA,
                'is_active' => false,
            ]
        );
    }
}
