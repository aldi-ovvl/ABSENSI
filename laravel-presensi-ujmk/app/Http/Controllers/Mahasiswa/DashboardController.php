<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use App\Models\SesiPresensi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa()->with([
            'programStudi',
            'kelas',
            'kelasMataKuliah' => fn ($q) => $q->where('kelas_mata_kuliah.is_active', true)
                ->with(['mataKuliah', 'dosen', 'kelas', 'jadwal', 'sesiPresensi.presensi']),
        ])->first();

        $ringkasan = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0];
        $riwayatTerbaru = collect();
        $jadwalPerHari = collect();
        $sesiAktif = null;
        $persentaseTotal = 0;

        if ($mahasiswa) {
            $presensiSaya = Presensi::query()
                ->with(['sesi.jadwal.kelasMataKuliah.mataKuliah'])
                ->where('mahasiswa_id', $mahasiswa->id)
                ->latest('created_at')
                ->get();

            foreach (['H', 'I', 'S', 'A'] as $kode) {
                $ringkasan[$kode] = $presensiSaya->where('status', $kode)->count();
            }

            $total = array_sum($ringkasan);
            $persentaseTotal = $total > 0 ? (int) round(($ringkasan['H'] / $total) * 100) : 0;

            $riwayatTerbaru = $presensiSaya->take(5);

            $kelasMkIds = $mahasiswa->kelasMataKuliah->pluck('id');
            if ($kelasMkIds->isNotEmpty()) {
                $sesiAktif = SesiPresensi::query()
                    ->with(['jadwal.kelasMataKuliah.mataKuliah', 'jadwal.kelasMataKuliah.dosen'])
                    ->where('status', 'dibuka')
                    ->whereHas('jadwal', fn ($q) => $q->whereIn('kelas_mata_kuliah_id', $kelasMkIds))
                    ->latest('waktu_buka')
                    ->first();
            }

            $jadwalRows = collect();
            foreach ($mahasiswa->kelasMataKuliah as $kmk) {
                $mhsPresensi = $kmk->sesiPresensi
                    ->flatMap->presensi
                    ->where('mahasiswa_id', $mahasiswa->id);
                $t = $mhsPresensi->count();
                $h = $mhsPresensi->where('status', 'H')->count();
                $pct = $t > 0 ? (int) round(($h / $t) * 100) : 0;

                foreach ($kmk->jadwal as $jdw) {
                    $jadwalRows->push([
                        'hari' => $jdw->hari,
                        'jam' => substr($jdw->jam_mulai, 0, 5).' - '.substr($jdw->jam_selesai, 0, 5),
                        'mata_kuliah' => $kmk->mataKuliah->nama,
                        'dosen' => $kmk->dosen->nama_lengkap,
                        'kelas' => $kmk->kelas->nama,
                        'pertemuan' => $kmk->sesiPresensi->count(),
                        'persentase' => $pct,
                    ]);
                }
            }

            $jadwalPerHari = $jadwalRows->groupBy('hari');
        }

        return view('mahasiswa.dashboard', [
            'mahasiswa' => $mahasiswa,
            'ringkasan' => $ringkasan,
            'persentaseTotal' => $persentaseTotal,
            'sesiAktif' => $sesiAktif,
            'jadwalPerHari' => $jadwalPerHari,
            'riwayatTerbaru' => $riwayatTerbaru,
        ]);
    }

    public function modulePlaceholder(string $modul): View
    {
        $map = [
            'presensi' => ['Input Kode Presensi', 'Pengiriman kode presensi sesi aktif dan validasi GPS akan diaktifkan pada tahap berikutnya.'],
            'riwayat' => ['Riwayat Presensi', 'Filter riwayat lengkap, unduh rekap CSV, dan cetak akan diaktifkan pada tahap berikutnya.'],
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
