<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\KelasMataKuliah;
use App\Models\SesiPresensi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $dosen = $user->dosen()->with('programStudi')->first();

        $penugasan = collect();
        $sesiAktif = null;

        if ($dosen) {
            $penugasan = KelasMataKuliah::query()
                ->with([
                    'kelas',
                    'mataKuliah',
                    'jadwal',
                    'mahasiswa',
                    'sesiPresensi.presensi',
                ])
                ->where('dosen_id', $dosen->id)
                ->where('is_active', true)
                ->get()
                ->map(function (KelasMataKuliah $item) {
                    $semuaPresensi = $item->sesiPresensi->flatMap->presensi;
                    $total = $semuaPresensi->count();
                    $hadir = $semuaPresensi->where('status', 'H')->count();

                    return [
                        'model' => $item,
                        'persentase' => $total > 0 ? (int) round(($hadir / $total) * 100) : 0,
                        'ada_data' => $total > 0,
                        'sesi_aktif' => $item->sesiPresensi->contains(fn ($s) => $s->status === 'dibuka'),
                    ];
                });

            $sesiAktif = SesiPresensi::query()
                ->with(['jadwal.kelasMataKuliah.mataKuliah', 'jadwal.kelasMataKuliah.kelas', 'presensi'])
                ->where('dosen_id', $dosen->id)
                ->where('status', 'dibuka')
                ->latest('waktu_buka')
                ->first();
        }

        $stats = [
            'mata_kuliah' => $penugasan->pluck('model.mata_kuliah_id')->unique()->count(),
            'kelas' => $penugasan->pluck('model.kelas_id')->unique()->count(),
            'sesi_aktif' => $sesiAktif ? 1 : 0,
        ];

        return view('dosen.dashboard', [
            'dosen' => $dosen,
            'stats' => $stats,
            'sesiAktif' => $sesiAktif,
            'penugasan' => $penugasan,
        ]);
    }

    public function modulePlaceholder(string $modul): View
    {
        $map = [
            'sesi' => ['Sesi Presensi', 'Pembukaan sesi, kode presensi, dan validasi GPS akan diaktifkan pada tahap berikutnya.'],
            'kehadiran' => ['Daftar Kehadiran', 'Monitoring dan koreksi status kehadiran mahasiswa akan diaktifkan pada tahap berikutnya.'],
            'rekap' => ['Rekap Presensi', 'Rekapitulasi per pertemuan dan ekspor laporan akan diaktifkan pada tahap berikutnya.'],
            'izin' => ['Persetujuan Izin', 'Peninjauan pengajuan izin dan sakit mahasiswa akan diaktifkan pada tahap berikutnya.'],
            'profil' => ['Profil Saya', 'Pengelolaan profil lengkap dosen akan diaktifkan pada tahap berikutnya. Saat ini perubahan kata sandi sudah tersedia.'],
        ];

        abort_unless(array_key_exists($modul, $map), 404);

        return view('shared.coming-soon', [
            'title' => $map[$modul][0],
            'subtitle' => $map[$modul][1],
            'roleLabel' => 'Dosen',
            'backRoute' => 'dosen.dashboard',
        ]);
    }
}
