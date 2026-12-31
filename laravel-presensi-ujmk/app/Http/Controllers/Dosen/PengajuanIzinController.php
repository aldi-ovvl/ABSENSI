<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dosen\ApprovePengajuanIzinRequest;
use App\Http\Requests\Dosen\RejectPengajuanIzinRequest;
use App\Models\KelasMataKuliah;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Services\PengajuanIzinService;
use App\Services\SesiPresensiService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PengajuanIzinController extends Controller
{
    public function index(Request $request, SesiPresensiService $sesiService): View
    {
        $sesiService->closeExpiredSessions();

        $dosen = $request->user()->dosen;
        abort_unless($dosen !== null, 403, 'Profil dosen belum terhubung.');

        $statusFilter = (string) $request->query('status', '');
        $jenisFilter = (string) $request->query('jenis', '');
        $kmkFilter = (string) $request->query('kelas_mata_kuliah_id', '');

        $kelasList = KelasMataKuliah::query()
            ->with(['mataKuliah', 'kelas'])
            ->where('dosen_id', $dosen->id)
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get();

        $ownedKmkIds = $kelasList->pluck('id')->all();

        $baseQuery = PengajuanIzin::query()
            ->where(function ($query) use ($ownedKmkIds, $dosen) {
                if ($ownedKmkIds !== []) {
                    $query->whereIn('kelas_mata_kuliah_id', $ownedKmkIds);
                } else {
                    $query->whereRaw('1 = 0');
                }
                $query->orWhereHas('sesi', fn ($q) => $q->where('dosen_id', $dosen->id));
            });

        $pengajuanList = (clone $baseQuery)
            ->with([
                'mahasiswa',
                'sesi.jadwal.kelasMataKuliah.mataKuliah',
                'sesi.jadwal.kelasMataKuliah.kelas',
                'kelasMataKuliah.mataKuliah',
                'kelasMataKuliah.kelas',
                'peninjau',
            ])
            ->when(
                in_array($statusFilter, [
                    PengajuanIzin::STATUS_MENUNGGU,
                    PengajuanIzin::STATUS_DISETUJUI,
                    PengajuanIzin::STATUS_DITOLAK,
                ], true),
                fn ($q) => $q->where('status', $statusFilter)
            )
            ->when(
                in_array($jenisFilter, [PengajuanIzin::JENIS_IZIN, PengajuanIzin::JENIS_SAKIT], true),
                fn ($q) => $q->where('jenis', $jenisFilter)
            )
            ->when($kmkFilter !== '' && in_array((int) $kmkFilter, $ownedKmkIds, true), fn ($q) => $q->where('kelas_mata_kuliah_id', (int) $kmkFilter))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $ringkasan = [
            'menunggu' => (clone $baseQuery)->where('status', PengajuanIzin::STATUS_MENUNGGU)->count(),
            'disetujui' => (clone $baseQuery)->where('status', PengajuanIzin::STATUS_DISETUJUI)->count(),
            'ditolak' => (clone $baseQuery)->where('status', PengajuanIzin::STATUS_DITOLAK)->count(),
        ];

        return view('dosen.izin.index', compact(
            'dosen',
            'pengajuanList',
            'kelasList',
            'ringkasan',
            'statusFilter',
            'jenisFilter',
            'kmkFilter'
        ));
    }

    public function show(PengajuanIzin $pengajuanIzin, SesiPresensiService $sesiService): View
    {
        $sesiService->closeExpiredSessions();

        $pengajuanIzin->load([
            'mahasiswa.programStudi',
            'sesi.jadwal.kelasMataKuliah.mataKuliah',
            'sesi.jadwal.kelasMataKuliah.kelas',
            'sesi.jadwal.kelasMataKuliah.dosen',
            'kelasMataKuliah.mataKuliah',
            'kelasMataKuliah.kelas',
            'kelasMataKuliah.dosen',
            'peninjau',
            'koreksiLogs.pengoreksi',
        ]);

        Gate::authorize('view', $pengajuanIzin);

        $presensiSaatIni = null;
        if ($pengajuanIzin->sesi_presensi_id) {
            $presensiSaatIni = Presensi::query()
                ->where('sesi_presensi_id', $pengajuanIzin->sesi_presensi_id)
                ->where('mahasiswa_id', $pengajuanIzin->mahasiswa_id)
                ->first();
        }

        return view('dosen.izin.show', compact('pengajuanIzin', 'presensiSaatIni'));
    }

    public function approve(
        ApprovePengajuanIzinRequest $request,
        PengajuanIzin $pengajuanIzin,
        PengajuanIzinService $service
    ): RedirectResponse {
        $pengajuanIzin->loadMissing(['kelasMataKuliah', 'sesi.jadwal.kelasMataKuliah']);
        Gate::authorize('review', $pengajuanIzin);

        try {
            $service->approve(
                $pengajuanIzin,
                $request->user()->dosen,
                $request->user(),
                $request->validated('catatan_peninjau')
            );
        } catch (DomainException $e) {
            return back()->with('warning', $e->getMessage());
        }

        return redirect()
            ->route('dosen.izin.show', $pengajuanIzin)
            ->with('status', 'Pengajuan '.$pengajuanIzin->jenis_label.' berhasil disetujui dan status presensi diperbarui menjadi '.$pengajuanIzin->target_status.'.');
    }

    public function reject(
        RejectPengajuanIzinRequest $request,
        PengajuanIzin $pengajuanIzin,
        PengajuanIzinService $service
    ): RedirectResponse {
        $pengajuanIzin->loadMissing(['kelasMataKuliah', 'sesi.jadwal.kelasMataKuliah']);
        Gate::authorize('review', $pengajuanIzin);

        try {
            $service->reject(
                $pengajuanIzin,
                $request->user()->dosen,
                $request->user(),
                (string) $request->validated('catatan_peninjau')
            );
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('warning', $e->getMessage());
        }

        return redirect()
            ->route('dosen.izin.show', $pengajuanIzin)
            ->with('status', 'Pengajuan telah ditolak. Status presensi mahasiswa tidak diubah menjadi Izin/Sakit.');
    }
}
