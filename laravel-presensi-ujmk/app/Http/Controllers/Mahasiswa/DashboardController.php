<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use App\Models\SesiPresensi;
use App\Services\AttendanceCalculationService;
use App\Services\SesiPresensiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        SesiPresensiService $sesiService,
        AttendanceCalculationService $calculator
    ): View {
        $sesiService->closeExpiredSessions();

        $user = $request->user();
        $mahasiswa = $user->mahasiswa()->with([
            'programStudi',
            'kelas',
            'kelasMataKuliah' => fn ($q) => $q->where('kelas_mata_kuliah.is_active', true)
                ->with(['mataKuliah', 'dosen', 'kelas', 'jadwal', 'sesiPresensi']),
        ])->first();

        $ringkasan = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0];
        $riwayatTerbaru = collect();
        $jadwalPerHari = collect();
        $sesiAktif = null;
        $persentaseTotal = null;
        $persentaseFormatted = '-';
        $memenuhiBatas = null;

        if ($mahasiswa) {
            $statTotal = $calculator->calculateForMahasiswa($mahasiswa);
            $ringkasan = [
                'H' => $statTotal['H'],
                'I' => $statTotal['I'],
                'S' => $statTotal['S'],
                'A' => $statTotal['A'],
            ];
            $persentaseTotal = $statTotal['persentase'];
            $persentaseFormatted = $statTotal['persentase_formatted'];
            $memenuhiBatas = $statTotal['memenuhi_batas'];

            $riwayatTerbaru = Presensi::query()
                ->with(['sesi.jadwal.kelasMataKuliah.mataKuliah'])
                ->where('mahasiswa_id', $mahasiswa->id)
                ->latest('created_at')
                ->take(5)
                ->get();

            $kelasMkIds = $mahasiswa->kelasMataKuliah->pluck('id');
            if ($kelasMkIds->isNotEmpty()) {
                $sesiAktif = SesiPresensi::query()
                    ->with(['jadwal.kelasMataKuliah.mataKuliah', 'jadwal.kelasMataKuliah.dosen'])
                    ->open()
                    ->whereHas('jadwal', fn ($q) => $q->whereIn('kelas_mata_kuliah_id', $kelasMkIds))
                    ->latest('waktu_buka')
                    ->first();
            }

            $jadwalRows = collect();
            foreach ($mahasiswa->kelasMataKuliah as $kmk) {
                $statKelas = $calculator->calculateForMahasiswa($mahasiswa, $kmk->id);

                foreach ($kmk->jadwal as $jdw) {
                    $jadwalRows->push([
                        'hari' => $jdw->hari,
                        'jam' => substr($jdw->jam_mulai, 0, 5).' - '.substr($jdw->jam_selesai, 0, 5),
                        'mata_kuliah' => $kmk->mataKuliah->nama,
                        'dosen' => $kmk->dosen->nama_lengkap,
                        'kelas' => $kmk->kelas->nama,
                        'pertemuan' => $statKelas['total_sesi_ditutup'],
                        'persentase' => $statKelas['persentase'],
                        'persentase_formatted' => $statKelas['persentase_formatted'],
                        'memenuhi_batas' => $statKelas['memenuhi_batas'],
                    ]);
                }
            }

            $jadwalPerHari = $jadwalRows->groupBy('hari');
        }

        return view('mahasiswa.dashboard', [
            'mahasiswa' => $mahasiswa,
            'ringkasan' => $ringkasan,
            'persentaseTotal' => $persentaseTotal,
            'persentaseFormatted' => $persentaseFormatted,
            'memenuhiBatas' => $memenuhiBatas,
            'sesiAktif' => $sesiAktif,
            'jadwalPerHari' => $jadwalPerHari,
            'riwayatTerbaru' => $riwayatTerbaru,
        ]);
    }

    public function modulePlaceholder(string $modul): View
    {
        $map = [
            'izin' => ['Pengajuan Izin', 'Formulir pengajuan izin/sakit beserta unggah bukti pendukung akan diaktifkan pada tahap berikutnya.'],
            'profil' => ['Profil Saya', 'Pengelolaan profil lengkap mahasiswa akan diaktifkan pada tahap berikutnya. Saat ini perubahan kata sandi sudah tersedia.'],
        ];

        abort_unless(array_key_exists($modul, $map), 404);

        return view('shared.coming-soon', [
            'title' => $map[$modul][0],
            'subtitle' => $map[$modul][1],
            'roleLabel' => 'Mahasiswa',
            'backRoute' => 'mahasiswa.dashboard',
        ]);
    }
}
