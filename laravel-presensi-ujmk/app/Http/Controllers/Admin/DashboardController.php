<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\User;
use App\Services\AttendanceCalculationService;
use App\Services\SesiPresensiService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        SesiPresensiService $sesiService,
        AttendanceCalculationService $calculator
    ): View {
        $sesiService->closeExpiredSessions();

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

        $kelasMataKuliahModels = KelasMataKuliah::query()
            ->with([
                'kelas.programStudi',
                'mataKuliah',
                'dosen',
                'jadwal',
                'mahasiswa',
                'sesiPresensi',
            ])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $overall = $calculator->calculateOverall($kelasMataKuliahModels);

        $penugasanList = $kelasMataKuliahModels
            ->map(function (KelasMataKuliah $item) use ($calculator) {
                $stat = $calculator->calculateForClass($item);
                $sesiAktif = $item->sesiPresensi->contains(fn ($s) => $s->isOpen());

                return [
                    'model' => $item,
                    'persentase' => $stat['persentase'],
                    'persentase_formatted' => $stat['persentase_formatted'],
                    'ada_data' => $stat['total_sesi_ditutup'] > 0,
                    'memenuhi_batas' => $stat['memenuhi_batas'],
                    'sesi_aktif' => $sesiAktif,
                ];
            });

        return view('admin.dashboard', [
            'stats' => $stats,
            'rataKehadiran' => $overall['persentase'],
            'rataKehadiranFormatted' => $overall['persentase_formatted'],
            'rataMemenuhiBatas' => $overall['memenuhi_batas'],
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
