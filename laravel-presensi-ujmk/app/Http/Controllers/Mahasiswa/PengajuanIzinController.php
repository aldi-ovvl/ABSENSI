<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StorePengajuanIzinRequest;
use App\Models\KelasMataKuliah;
use App\Models\PengajuanIzin;
use App\Models\SesiPresensi;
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

        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa !== null, 403, 'Profil mahasiswa belum terhubung.');

        $statusFilter = (string) $request->query('status', '');
        $jenisFilter = (string) $request->query('jenis', '');
        $kmkFilter = (string) $request->query('kelas_mata_kuliah_id', '');

        $pengajuanList = PengajuanIzin::query()
            ->with([
                'sesi.jadwal.kelasMataKuliah.mataKuliah',
                'sesi.jadwal.kelasMataKuliah.kelas',
                'kelasMataKuliah.mataKuliah',
                'kelasMataKuliah.kelas',
                'peninjau',
            ])
            ->where('mahasiswa_id', $mahasiswa->id)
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
            ->when($kmkFilter !== '', fn ($q) => $q->where('kelas_mata_kuliah_id', (int) $kmkFilter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $kelasList = $mahasiswa->semuaKelasMataKuliah()
            ->with(['mataKuliah', 'kelas'])
            ->get();

        $ringkasan = [
            'menunggu' => PengajuanIzin::query()->where('mahasiswa_id', $mahasiswa->id)->where('status', PengajuanIzin::STATUS_MENUNGGU)->count(),
            'disetujui' => PengajuanIzin::query()->where('mahasiswa_id', $mahasiswa->id)->where('status', PengajuanIzin::STATUS_DISETUJUI)->count(),
            'ditolak' => PengajuanIzin::query()->where('mahasiswa_id', $mahasiswa->id)->where('status', PengajuanIzin::STATUS_DITOLAK)->count(),
        ];

        return view('mahasiswa.izin.index', compact(
            'mahasiswa',
            'pengajuanList',
            'kelasList',
            'ringkasan',
            'statusFilter',
            'jenisFilter',
            'kmkFilter'
        ));
    }

    public function create(Request $request, SesiPresensiService $sesiService): View
    {
        $sesiService->closeExpiredSessions();

        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa !== null, 403, 'Profil mahasiswa belum terhubung.');

        $selectedKmkId = $request->query('kelas_mata_kuliah_id');
        $selectedSesiId = $request->query('sesi_presensi_id');

        $pesertaMap = $mahasiswa->pesertaKelas()
            ->whereIn('status', ['aktif', 'mengulang'])
            ->get()
            ->keyBy('kelas_mata_kuliah_id');

        $kelasList = KelasMataKuliah::query()
            ->with(['mataKuliah', 'kelas', 'dosen'])
            ->whereIn('id', $pesertaMap->keys()->all())
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $activeKmkIds = $kelasList->pluck('id')->all();

        $sesiList = collect();
        $activeRequestMap = [];

        if ($activeKmkIds !== []) {
            $sesiList = SesiPresensi::query()
                ->with(['jadwal.kelasMataKuliah.mataKuliah', 'jadwal.kelasMataKuliah.kelas', 'jadwal.kelasMataKuliah.dosen'])
                ->whereIn('status', ['dibuka', 'ditutup'])
                ->whereNotNull('waktu_buka')
                ->where('waktu_buka', '<=', now())
                ->whereHas('jadwal', fn ($q) => $q->whereIn('kelas_mata_kuliah_id', $activeKmkIds))
                ->orderByDesc('tanggal')
                ->orderByDesc('waktu_buka')
                ->get()
                ->filter(function (SesiPresensi $sesi) use ($pesertaMap): bool {
                    $kmkId = $sesi->jadwal?->kelas_mata_kuliah_id;
                    $peserta = $kmkId ? $pesertaMap->get($kmkId) : null;

                    return $peserta !== null && $peserta->isEligibleForSession($sesi);
                })
                ->values();

            if ($sesiList->isNotEmpty()) {
                $activeRequestMap = PengajuanIzin::query()
                    ->where('mahasiswa_id', $mahasiswa->id)
                    ->whereIn('sesi_presensi_id', $sesiList->pluck('id')->all())
                    ->whereIn('status', [PengajuanIzin::STATUS_MENUNGGU, PengajuanIzin::STATUS_DISETUJUI])
                    ->pluck('status', 'sesi_presensi_id')
                    ->all();
            }
        }

        return view('mahasiswa.izin.create', compact(
            'mahasiswa',
            'kelasList',
            'sesiList',
            'activeRequestMap',
            'selectedKmkId',
            'selectedSesiId'
        ));
    }

    public function store(StorePengajuanIzinRequest $request, PengajuanIzinService $service): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa !== null, 403, 'Profil mahasiswa belum terhubung.');

        $sesi = SesiPresensi::query()
            ->with(['jadwal.kelasMataKuliah'])
            ->findOrFail((int) $request->validated('sesi_presensi_id'));

        try {
            $pengajuan = $service->submit(
                $mahasiswa,
                $sesi,
                (string) $request->validated('jenis'),
                (string) $request->validated('alasan'),
                $request->file('bukti')
            );
        } catch (DomainException $e) {
            return back()
                ->withInput($request->except('bukti'))
                ->withErrors(['sesi_presensi_id' => $e->getMessage()]);
        }

        return redirect()
            ->route('mahasiswa.izin.show', $pengajuan)
            ->with('status', 'Pengajuan '.$pengajuan->jenis_label.' berhasil dikirim dan sedang menunggu peninjauan dosen.');
    }

    public function show(PengajuanIzin $pengajuanIzin): View
    {
        $pengajuanIzin->load([
            'mahasiswa',
            'sesi.jadwal.kelasMataKuliah.mataKuliah',
            'sesi.jadwal.kelasMataKuliah.kelas',
            'sesi.jadwal.kelasMataKuliah.dosen',
            'kelasMataKuliah.mataKuliah',
            'kelasMataKuliah.kelas',
            'kelasMataKuliah.dosen',
            'peninjau',
        ]);

        Gate::authorize('view', $pengajuanIzin);

        return view('mahasiswa.izin.show', compact('pengajuanIzin'));
    }
}
