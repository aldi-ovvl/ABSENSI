<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dosen\DaftarKehadiranFilterRequest;
use App\Models\KelasMataKuliah;
use App\Models\SesiPresensi;
use App\Services\AttendanceReportService;
use App\Services\SesiPresensiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DaftarKehadiranController extends Controller
{
    public function index(Request $request, SesiPresensiService $sesiService): View
    {
        $sesiService->closeExpiredSessions();

        $dosen = $request->user()->dosen;
        abort_unless($dosen !== null, 403, 'Profil dosen belum terhubung.');

        $kelasFilter = (string) $request->query('kelas_id', '');
        $mkFilter = (string) $request->query('mata_kuliah_id', '');

        $ownedKmk = KelasMataKuliah::query()
            ->with(['kelas', 'mataKuliah'])
            ->where('dosen_id', $dosen->id)
            ->orderByDesc('is_active')
            ->orderBy('kelas_id')
            ->get();

        $kelasList = $ownedKmk->pluck('kelas')->filter()->unique('id')->sortBy('nama')->values();
        $mataKuliahList = $ownedKmk->pluck('mataKuliah')->filter()->unique('id')->sortBy('nama')->values();

        if ($kelasFilter !== '') {
            abort_unless(
                $kelasList->contains('id', (int) $kelasFilter),
                403,
                'Anda tidak berhak mengakses daftar kehadiran kelas dosen lain.'
            );
        }

        if ($mkFilter !== '') {
            abort_unless(
                $mataKuliahList->contains('id', (int) $mkFilter),
                403,
                'Anda tidak berhak mengakses daftar kehadiran mata kuliah dosen lain.'
            );
        }

        $sesiList = SesiPresensi::query()
            ->with(['jadwal.kelasMataKuliah.kelas', 'jadwal.kelasMataKuliah.mataKuliah'])
            ->withCount('presensi')
            ->where('dosen_id', $dosen->id)
            ->whereHas('jadwal.kelasMataKuliah', function ($query) use ($dosen, $kelasFilter, $mkFilter) {
                $query->where('dosen_id', $dosen->id)
                    ->when($kelasFilter !== '', fn ($q) => $q->where('kelas_id', (int) $kelasFilter))
                    ->when($mkFilter !== '', fn ($q) => $q->where('mata_kuliah_id', (int) $mkFilter));
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('waktu_buka')
            ->paginate(12)
            ->withQueryString();

        return view('dosen.kehadiran.index', compact(
            'dosen',
            'sesiList',
            'kelasList',
            'mataKuliahList',
            'kelasFilter',
            'mkFilter'
        ));
    }

    public function show(
        DaftarKehadiranFilterRequest $request,
        SesiPresensi $sesi,
        SesiPresensiService $sesiService,
        AttendanceReportService $reportService
    ): View {
        $sesi->load([
            'jadwal.kelasMataKuliah.kelas.programStudi',
            'jadwal.kelasMataKuliah.mataKuliah',
            'jadwal.kelasMataKuliah.dosen',
        ]);

        Gate::authorize('view', $sesi);

        // Tutup sesi kedaluwarsa terlebih dahulu agar peserta yang belum presensi tercatat Alfa.
        if ($sesi->status === 'dibuka' && $sesi->isExpired()) {
            $sesiService->closeSession($sesi, null, true);
            $sesi->refresh()->load([
                'jadwal.kelasMataKuliah.kelas.programStudi',
                'jadwal.kelasMataKuliah.mataKuliah',
                'jadwal.kelasMataKuliah.dosen',
            ]);
        }

        $filters = $request->validated();
        $result = $reportService->buildSessionAttendance($sesi, $filters, $request, 15);

        return view('dosen.kehadiran.show', [
            'sesi' => $sesi,
            'rows' => $result['rows'],
            'ringkasan' => $result['ringkasan'],
            'search' => (string) ($filters['q'] ?? ''),
            'statusFilter' => (string) ($filters['status'] ?? ''),
        ]);
    }
}
