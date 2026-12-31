<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PesertaKelasRequest;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PesertaKelas;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PesertaKelasController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kelasId = (string) $request->query('kelas_id', '');
        $mataKuliahId = (string) $request->query('mata_kuliah_id', '');
        $penugasanId = (string) $request->query('kelas_mata_kuliah_id', '');
        $status = (string) $request->query('status', '');

        $pesertaList = PesertaKelas::query()
            ->with([
                'mahasiswa.programStudi',
                'kelasMataKuliah.kelas',
                'kelasMataKuliah.mataKuliah',
                'kelasMataKuliah.dosen',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('mahasiswa', function ($q) use ($search) {
                    $q->where('nim', 'like', "%{$search}%")
                        ->orWhere('nama_lengkap', 'like', "%{$search}%");
                });
            })
            ->when($penugasanId !== '', fn ($q) => $q->where('kelas_mata_kuliah_id', (int) $penugasanId))
            ->when($kelasId !== '', function ($query) use ($kelasId) {
                $query->whereHas('kelasMataKuliah', fn ($q) => $q->where('kelas_id', (int) $kelasId));
            })
            ->when($mataKuliahId !== '', function ($query) use ($mataKuliahId) {
                $query->whereHas('kelasMataKuliah', fn ($q) => $q->where('mata_kuliah_id', (int) $mataKuliahId));
            })
            ->when(in_array($status, ['aktif', 'mengulang', 'keluar'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        $kelasList = Kelas::query()->orderBy('nama')->get();
        $mataKuliahList = MataKuliah::query()->orderBy('nama')->get();
        $penugasanList = KelasMataKuliah::query()
            ->with(['kelas', 'mataKuliah'])
            ->orderByDesc('tahun_ajaran')
            ->orderBy('id')
            ->get();

        return view('admin.peserta-kelas.index', compact(
            'pesertaList',
            'kelasList',
            'mataKuliahList',
            'penugasanList',
            'search',
            'kelasId',
            'mataKuliahId',
            'penugasanId',
            'status'
        ));
    }

    public function create(Request $request): View
    {
        $peserta = new PesertaKelas([
            'kelas_mata_kuliah_id' => $request->query('kelas_mata_kuliah_id') ?: null,
            'status' => 'aktif',
            'tanggal_daftar' => now()->toDateString(),
        ]);

        return view('admin.peserta-kelas.create', $this->formOptions($peserta));
    }

    public function store(PesertaKelasRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $now = now();
        if (empty($data['tanggal_daftar'])) {
            $data['tanggal_daftar'] = $now->toDateString();
            $data['waktu_daftar'] = $now;
        } else {
            $data['waktu_daftar'] = $data['tanggal_daftar'] === $now->toDateString()
                ? $now
                : Carbon::parse($data['tanggal_daftar'])->startOfDay();
        }

        $peserta = PesertaKelas::query()->create($data);

        return redirect()
            ->route('admin.peserta-kelas.index', ['kelas_mata_kuliah_id' => $peserta->kelas_mata_kuliah_id])
            ->with('status', 'Mahasiswa berhasil ditambahkan sebagai peserta kelas.');
    }

    public function edit(PesertaKelas $pesertaKelas): View
    {
        return view('admin.peserta-kelas.edit', $this->formOptions($pesertaKelas));
    }

    public function update(PesertaKelasRequest $request, PesertaKelas $pesertaKelas): RedirectResponse
    {
        $data = $request->validated();
        $oldTanggal = $pesertaKelas->tanggal_daftar?->format('Y-m-d');
        $newTanggal = $data['tanggal_daftar'] ?? null;

        if ($newTanggal !== null && $newTanggal !== $oldTanggal) {
            $data['waktu_daftar'] = Carbon::parse($newTanggal)->startOfDay();
        } else {
            unset($data['waktu_daftar']);
        }

        $pesertaKelas->update($data);

        return redirect()
            ->route('admin.peserta-kelas.index', ['kelas_mata_kuliah_id' => $pesertaKelas->kelas_mata_kuliah_id])
            ->with('status', 'Data peserta kelas berhasil diperbarui.');
    }

    public function keluarkan(PesertaKelas $pesertaKelas): RedirectResponse
    {
        $pesertaKelas->update(['status' => 'keluar']);

        $nama = $pesertaKelas->mahasiswa?->nama_lengkap ?? 'Mahasiswa';

        return back()->with('status', "{$nama} ditandai berstatus keluar dari kelas. Riwayat presensi sebelumnya tetap tersimpan.");
    }

    public function aktifkan(PesertaKelas $pesertaKelas): RedirectResponse
    {
        $pesertaKelas->update(['status' => 'aktif']);

        $nama = $pesertaKelas->mahasiswa?->nama_lengkap ?? 'Mahasiswa';

        return back()->with('status', "{$nama} diaktifkan kembali sebagai peserta kelas.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(PesertaKelas $peserta): array
    {
        return [
            'peserta' => $peserta,
            'penugasanList' => KelasMataKuliah::query()
                ->with(['kelas.programStudi', 'mataKuliah', 'dosen'])
                ->orderByDesc('is_active')
                ->orderByDesc('tahun_ajaran')
                ->get(),
            'mahasiswaList' => Mahasiswa::query()
                ->with(['programStudi', 'kelas'])
                ->orderBy('nim')
                ->get(),
        ];
    }
}
