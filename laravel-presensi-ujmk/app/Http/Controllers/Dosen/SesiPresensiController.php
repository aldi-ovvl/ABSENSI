<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dosen\ExtendSesiPresensiRequest;
use App\Http\Requests\Dosen\KoreksiPresensiRequest;
use App\Http\Requests\Dosen\OpenSesiPresensiRequest;
use App\Models\JadwalPerkuliahan;
use App\Models\Mahasiswa;
use App\Models\PesertaKelas;
use App\Models\Presensi;
use App\Models\SesiPresensi;
use App\Services\SesiPresensiService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SesiPresensiController extends Controller
{
    public function index(Request $request, SesiPresensiService $service): View
    {
        // Tutup sesi kedaluwarsa secara aman jika scheduler belum sempat berjalan.
        $service->closeExpiredSessions();

        $dosen = $request->user()->dosen;
        abort_unless($dosen !== null, 403, 'Profil dosen belum terhubung.');

        $statusFilter = (string) $request->query('status', '');
        $jadwalFilter = (string) $request->query('jadwal_id', '');

        $jadwalList = JadwalPerkuliahan::query()
            ->with(['kelasMataKuliah.kelas', 'kelasMataKuliah.mataKuliah'])
            ->where('is_active', true)
            ->whereHas('kelasMataKuliah', fn ($q) => $q->where('dosen_id', $dosen->id)->where('is_active', true))
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        $sesiAktif = SesiPresensi::query()
            ->with(['jadwal.kelasMataKuliah.kelas', 'jadwal.kelasMataKuliah.mataKuliah', 'presensi'])
            ->where('dosen_id', $dosen->id)
            ->open()
            ->orderByDesc('waktu_buka')
            ->get();

        $sesiList = SesiPresensi::query()
            ->with(['jadwal.kelasMataKuliah.kelas', 'jadwal.kelasMataKuliah.mataKuliah'])
            ->withCount('presensi')
            ->where('dosen_id', $dosen->id)
            ->when(in_array($statusFilter, ['terjadwal', 'dibuka', 'ditutup', 'dibatalkan'], true), fn ($q) => $q->where('status', $statusFilter))
            ->when($jadwalFilter !== '', fn ($q) => $q->where('jadwal_perkuliahan_id', (int) $jadwalFilter))
            ->orderByDesc('tanggal')
            ->orderByDesc('waktu_buka')
            ->paginate(10)
            ->withQueryString();

        return view('dosen.sesi.index', compact(
            'dosen',
            'jadwalList',
            'sesiAktif',
            'sesiList',
            'statusFilter',
            'jadwalFilter'
        ));
    }

    public function create(Request $request): View
    {
        $dosen = $request->user()->dosen;
        abort_unless($dosen !== null, 403, 'Profil dosen belum terhubung.');

        $jadwalList = JadwalPerkuliahan::query()
            ->with(['kelasMataKuliah.kelas.programStudi', 'kelasMataKuliah.mataKuliah'])
            ->where('is_active', true)
            ->whereHas('kelasMataKuliah', fn ($q) => $q->where('dosen_id', $dosen->id)->where('is_active', true))
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        return view('dosen.sesi.create', compact('dosen', 'jadwalList'));
    }

    public function store(OpenSesiPresensiRequest $request, SesiPresensiService $service): RedirectResponse
    {
        $dosen = $request->user()->dosen;
        abort_unless($dosen !== null, 403, 'Profil dosen belum terhubung.');

        $jadwal = JadwalPerkuliahan::query()
            ->with(['kelasMataKuliah.kelas', 'kelasMataKuliah.mataKuliah'])
            ->findOrFail((int) $request->validated('jadwal_perkuliahan_id'));

        Gate::authorize('openForSchedule', [SesiPresensi::class, $jadwal]);

        try {
            $result = $service->openSession(
                $dosen,
                $jadwal,
                (int) $request->validated('durasi_menit'),
                $request->validated('materi'),
                $request->validated('catatan'),
                $request->validated('pertemuan_ke') ? (int) $request->validated('pertemuan_ke') : null
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('warning', $e->getMessage());
        }

        return redirect()
            ->route('dosen.sesi.show', $result['sesi'])
            ->with('status', 'Sesi presensi berhasil dibuka. Bagikan kode sesi aktif kepada mahasiswa di kelas.');
    }

    public function show(Request $request, SesiPresensi $sesi, SesiPresensiService $service): View
    {
        $sesi->load([
            'jadwal.kelasMataKuliah.kelas.programStudi',
            'jadwal.kelasMataKuliah.mataKuliah',
            'jadwal.kelasMataKuliah.dosen',
        ]);

        Gate::authorize('view', $sesi);

        // Jika sudah lewat waktu_tutup namun belum ditutup scheduler, tutup dengan aman sekarang.
        if ($sesi->status === 'dibuka' && $sesi->isExpired()) {
            $service->closeSession($sesi, null, true);
            $sesi->refresh()->load([
                'jadwal.kelasMataKuliah.kelas.programStudi',
                'jadwal.kelasMataKuliah.mataKuliah',
                'jadwal.kelasMataKuliah.dosen',
            ]);
        }

        $sesi->load([
            'penutup',
            'perpanjanganLogs.pengubah',
            'koreksiLogs.pengoreksi',
            'koreksiLogs.mahasiswa',
        ]);

        $kmkId = $sesi->jadwal?->kelas_mata_kuliah_id;
        $presensiMap = Presensi::query()
            ->with(['mahasiswa', 'pengoreksi'])
            ->where('sesi_presensi_id', $sesi->id)
            ->get()
            ->keyBy('mahasiswa_id');

        $pesertaRows = collect();
        if ($kmkId) {
            $pesertaList = PesertaKelas::query()
                ->with('mahasiswa')
                ->where('kelas_mata_kuliah_id', $kmkId)
                ->get()
                ->sortBy(fn (PesertaKelas $p) => $p->mahasiswa?->nim ?? '');

            foreach ($pesertaList as $peserta) {
                $record = $presensiMap->get($peserta->mahasiswa_id);
                $eligible = $peserta->isEligibleForSession($sesi);

                if (! $eligible && ! $record) {
                    continue;
                }

                $pesertaRows->push([
                    'mahasiswa' => $peserta->mahasiswa,
                    'peserta' => $peserta,
                    'presensi' => $record,
                    'eligible' => $eligible,
                ]);
            }
        }

        $ringkasan = [
            'H' => $presensiMap->where('status', 'H')->count(),
            'I' => $presensiMap->where('status', 'I')->count(),
            'S' => $presensiMap->where('status', 'S')->count(),
            'A' => $presensiMap->where('status', 'A')->count(),
            'total_peserta' => $pesertaRows->count(),
        ];

        $kodeAktif = $sesi->activeDisplayCode();

        return view('dosen.sesi.show', compact(
            'sesi',
            'kodeAktif',
            'pesertaRows',
            'ringkasan'
        ));
    }

    public function extend(ExtendSesiPresensiRequest $request, SesiPresensi $sesi, SesiPresensiService $service): RedirectResponse
    {
        $sesi->load('jadwal.kelasMataKuliah');
        Gate::authorize('extend', $sesi);

        try {
            $updated = $service->extendSession(
                $sesi,
                $request->user(),
                (int) $request->validated('tambah_menit'),
                $request->validated('catatan')
            );
        } catch (DomainException $e) {
            return back()->with('warning', $e->getMessage());
        }

        return redirect()
            ->route('dosen.sesi.show', $updated)
            ->with('status', 'Waktu sesi berhasil diperpanjang hingga '.$updated->waktu_tutup->format('d/m/Y H:i').'.');
    }

    public function close(Request $request, SesiPresensi $sesi, SesiPresensiService $service): RedirectResponse
    {
        $sesi->load('jadwal.kelasMataKuliah');
        Gate::authorize('close', $sesi);

        $result = $service->closeSession($sesi, $request->user(), false);

        if (! $result['closed']) {
            return back()->with('warning', 'Sesi ini sudah ditutup atau tidak dalam status dibuka.');
        }

        return redirect()
            ->route('dosen.sesi.show', $sesi)
            ->with('status', "Sesi presensi berhasil ditutup. {$result['created_alfa']} peserta yang belum presensi dicatat sebagai Alfa.");
    }

    public function koreksi(KoreksiPresensiRequest $request, SesiPresensi $sesi, SesiPresensiService $service): RedirectResponse
    {
        $sesi->load('jadwal.kelasMataKuliah');
        Gate::authorize('koreksi', $sesi);

        $mahasiswa = Mahasiswa::query()->findOrFail((int) $request->validated('mahasiswa_id'));

        try {
            $service->correctStatus(
                $sesi,
                $mahasiswa,
                $request->user(),
                (string) $request->validated('status'),
                (string) $request->validated('alasan')
            );
        } catch (DomainException $e) {
            return back()->with('warning', $e->getMessage());
        }

        return redirect()
            ->route('dosen.sesi.show', $sesi)
            ->with('status', "Status presensi {$mahasiswa->nama_lengkap} berhasil dikoreksi dan tercatat dalam log audit.");
    }
}
