<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use App\Models\Presensi;
use App\Models\SesiPresensi;
use App\Services\AttendanceCalculationService;
use App\Services\SesiPresensiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatPresensiController extends Controller
{
    public function index(
        Request $request,
        SesiPresensiService $sesiService,
        AttendanceCalculationService $calculator
    ): View {
        $sesiService->closeExpiredSessions();

        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa !== null, 403, 'Profil mahasiswa belum terhubung.');

        $mataKuliahId = (string) $request->query('mata_kuliah_id', '');
        $status = (string) $request->query('status', '');
        $dariTanggal = (string) $request->query('dari_tanggal', '');
        $sampaiTanggal = (string) $request->query('sampai_tanggal', '');
        $search = trim((string) $request->query('q', ''));

        $riwayat = Presensi::query()
            ->with([
                'sesi.jadwal.kelasMataKuliah.mataKuliah',
                'sesi.jadwal.kelasMataKuliah.dosen',
                'sesi.jadwal.kelasMataKuliah.kelas',
            ])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->when($mataKuliahId !== '', function ($query) use ($mataKuliahId) {
                $query->whereHas('sesi.jadwal.kelasMataKuliah', fn ($q) => $q->where('mata_kuliah_id', (int) $mataKuliahId));
            })
            ->when(in_array($status, ['H', 'I', 'S', 'A'], true), fn ($q) => $q->where('status', $status))
            ->when($dariTanggal !== '', function ($query) use ($dariTanggal) {
                $query->whereHas('sesi', fn ($q) => $q->whereDate('tanggal', '>=', $dariTanggal));
            })
            ->when($sampaiTanggal !== '', function ($query) use ($sampaiTanggal) {
                $query->whereHas('sesi', fn ($q) => $q->whereDate('tanggal', '<=', $sampaiTanggal));
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('catatan', 'like', "%{$search}%")
                        ->orWhereHas('sesi.jadwal.kelasMataKuliah.mataKuliah', function ($q) use ($search) {
                            $q->where('nama', 'like', "%{$search}%")
                                ->orWhere('kode', 'like', "%{$search}%");
                        })
                        ->orWhereHas('sesi.jadwal.kelasMataKuliah.dosen', fn ($q) => $q->where('nama_lengkap', 'like', "%{$search}%"))
                        ->orWhereHas('sesi.jadwal.kelasMataKuliah.kelas', fn ($q) => $q->where('nama', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc(
                SesiPresensi::query()
                    ->select('tanggal')
                    ->whereColumn('sesi_presensi.id', 'presensi.sesi_presensi_id')
                    ->limit(1)
            )
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $kmkIds = $mahasiswa->semuaKelasMataKuliah()->pluck('kelas_mata_kuliah.id');
        $mataKuliahList = MataKuliah::query()
            ->whereHas('penugasanKelas', fn ($q) => $q->whereIn('id', $kmkIds))
            ->orderBy('nama')
            ->get();

        // Hitung persentase kehadiran resmi secara keseluruhan & per mata kuliah
        $ringkasan = $calculator->calculateForMahasiswa($mahasiswa);

        $rekapPerKelas = $mahasiswa->semuaKelasMataKuliah()
            ->with(['mataKuliah', 'kelas', 'dosen'])
            ->get()
            ->map(function ($kmk) use ($calculator, $mahasiswa) {
                return [
                    'kmk' => $kmk,
                    'stat' => $calculator->calculateForMahasiswa($mahasiswa, $kmk->id),
                ];
            });

        return view('mahasiswa.riwayat.index', compact(
            'mahasiswa',
            'riwayat',
            'mataKuliahList',
            'ringkasan',
            'rekapPerKelas',
            'mataKuliahId',
            'status',
            'dariTanggal',
            'sampaiTanggal',
            'search'
        ));
    }
}
