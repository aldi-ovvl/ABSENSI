<?php

namespace Database\Seeders;

use App\Models\ProgramStudi;
use Illuminate\Database\Seeder;

class ProgramStudiSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'kode' => 'TI',
                'nama' => 'Teknik Informatika',
                'jenjang' => 'S1',
                'fakultas' => 'Fakultas Teknik dan Ilmu Komputer',
                'ketua_prodi' => 'Dr. Andi Pratama, M.Kom.',
                'is_active' => true,
            ],
            [
                'kode' => 'SI',
                'nama' => 'Sistem Informasi',
                'jenjang' => 'S1',
                'fakultas' => 'Fakultas Teknik dan Ilmu Komputer',
                'ketua_prodi' => 'Rina Sari, M.Kom.',
                'is_active' => true,
            ],
        ];

        foreach ($items as $item) {
            ProgramStudi::query()->updateOrCreate(
                ['kode' => $item['kode']],
                $item
            );
        }
    }
}
