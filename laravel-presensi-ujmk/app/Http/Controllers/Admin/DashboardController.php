<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Presensi;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalPresensi = Presensi::query()->count();
        $totalHadir = Presensi::query()->where('status', 'H')->count();
        $rataKehadiran = $totalPresensi > 0 ? round(($totalHadir / $totalPresensi) * 100) : 0;

        $stats = [
            'mahasiswa' => Mahasiswa::query()->count(),
            'dosen' => Dosen::query()->count(),
            'mata_kuliah' => MataKuliah::query()->count(),
            'kelas' => Kelas::query()->count(),
            'prodi' => ProgramStudi::query()->count(),
            'akun' => User::query()->count(),
        ];

        $programStudiList = ProgramStudi::query()
            ->withCount(['kelas', 'mahasiswa', 'mataKuliah'])
            ->orderBy('nama')
            ->get();

        $penugasanList = KelasMataKuliah::query()
            ->with([
                'kelas.programStudi',
                'mataKuliah',
                'dosen',
                'jadwal',
                'mahasiswa',
                'sesiPresensi.presensi',
            ])
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(function (KelasMataKuliah $item) {
                $semuaPresensi = $item->sesiPresensi->flatMap->presensi;
                $total = $semuaPresensi->count();
                $hadir = $semuaPresensi->where('status', 'H')->count();
                $sesiAktif = $item->sesiPresensi->contains(fn ($s) => $s->isOpen());

                return [
                    'model' => $item,
                    'persentase' => $total > 0 ? (int) round(($hadir / $total) * 100) : 0,
                    'ada_data' => $total > 0,
                    'sesi_aktif' => $sesiAktif,
                ];
            });

        return view('admin.dashboard', [
            'stats' => $stats,
            'rataKehadiran' => $rataKehadiran,
            'programStudiList' => $programStudiList,
            'penugasanList' => $penugasanList,
        ]);
    }

    public function modulePlaceholder(string $modul): View
    {
        $map = [
            'laporan' => ['Laporan Presensi', 'Ekspor CSV, cetak laporan, dan analitik EWS akan diaktifkan pada tahap berikutnya.'],
            'ews' => ['Early Warning System', 'Monitoring mahasiswa berisiko kehadiran rendah akan diaktifkan pada tahap berikutnya.'],
        ];

        abort_unless(array_key_exists($modul, $map), 404);

        return view('shared.coming-soon', [
            'title' => $map[$modul][0],
            'subtitle' => $map[$modul][1],
            'roleLabel' => 'Admin',
            'backRoute' => 'admin.dashboard',
        ]);
    }
}
