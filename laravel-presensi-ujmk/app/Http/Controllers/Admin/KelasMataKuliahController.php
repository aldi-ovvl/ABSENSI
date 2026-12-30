<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasMataKuliahRequest;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\MataKuliah;
use App\Services\JadwalConflictService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KelasMataKuliahController extends Controller
{
    public function index(Request $request): View
    {
        $dosenId = (string) $request->query('dosen_id', '');
        $kelasId = (string) $request->query('kelas_id', '');
        $mataKuliahId = (string) $request->query('mata_kuliah_id', '');
        $semester = (string) $request->query('semester', '');
        $tahunAjaran = trim((string) $request->query('tahun_ajaran', ''));
        $status = (string) $request->query('status', '');

        $penugasanList = KelasMataKuliah::query()
            ->with(['kelas.programStudi', 'mataKuliah', 'dosen', 'jadwal'])
            ->withCount(['mahasiswa', 'peserta', 'jadwal', 'sesiPresensi'])
            ->when($dosenId !== '', fn ($q) => $q->where('dosen_id', (int) $dosenId))
            ->when($kelasId !== '', fn ($q) => $q->where('kelas_id', (int) $kelasId))
            ->when($mataKuliahId !== '', fn ($q) => $q->where('mata_kuliah_id', (int) $mataKuliahId))
            ->when(in_array($semester, ['ganjil', 'genap', 'pendek'], true), fn ($q) => $q->where('semester', $semester))
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', 'like', "%{$tahunAjaran}%"))
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('tahun_ajaran')
            ->orderBy('semester')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $dosenList = Dosen::query()->orderBy('nama_lengkap')->get();
        $kelasList = Kelas::query()->with('programStudi')->orderBy('nama')->get();
        $mataKuliahList = MataKuliah::query()->orderBy('nama')->get();

        return view('admin.penugasan.index', compact(
            'penugasanList',
            'dosenList',
            'kelasList',
            'mataKuliahList',
            'dosenId',
            'kelasId',
            'mataKuliahId',
            'semester',
            'tahunAjaran',
            'status'
        ));
    }

    public function create(): View
    {
        $penugasan = new KelasMataKuliah([
            'tahun_ajaran' => now()->format('Y').'/'.((int) now()->format('Y') + 1),
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        return view('admin.penugasan.create', $this->formOptions($penugasan));
    }

    public function store(KelasMataKuliahRequest $request): RedirectResponse
    {
        $penugasan = KelasMataKuliah::query()->create($request->validated());

        return redirect()
            ->route('admin.penugasan.show', $penugasan)
            ->with('status', 'Penugasan dosen ke kelas mata kuliah berhasil ditambahkan.');
    }

    public function show(KelasMataKuliah $penugasan): View
    {
        $penugasan->load([
            'kelas.programStudi',
            'mataKuliah',
            'dosen',
            'jadwal' => fn ($q) => $q->orderBy('hari')->orderBy('jam_mulai'),
            'peserta' => fn ($q) => $q->with('mahasiswa')->orderByDesc('status')->orderBy('id'),
        ]);
        $totalSesi = $penugasan->sesiPresensi()->count();
        $terkunci = $penugasan->hasSesiPresensi();

        return view('admin.penugasan.show', compact('penugasan', 'totalSesi', 'terkunci'));
    }

    public function edit(KelasMataKuliah $penugasan): View
    {
        return view('admin.penugasan.edit', $this->formOptions($penugasan));
    }

    public function update(KelasMataKuliahRequest $request, KelasMataKuliah $penugasan): RedirectResponse
    {
        $data = $request->validated();

        if ($penugasan->hasSesiPresensi()) {
            $data['kelas_id'] = $penugasan->kelas_id;
            $data['mata_kuliah_id'] = $penugasan->mata_kuliah_id;
            $data['dosen_id'] = $penugasan->dosen_id;
        }

        $penugasan->update($data);

        return redirect()
            ->route('admin.penugasan.show', $penugasan)
            ->with('status', 'Penugasan dosen berhasil diperbarui.');
    }

    public function toggleStatus(KelasMataKuliah $penugasan, JadwalConflictService $conflicts): RedirectResponse
    {
        $result = DB::transaction(function () use ($penugasan, $conflicts): array {
            $locked = KelasMataKuliah::query()
                ->whereKey($penugasan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $nextStatus = ! $locked->is_active;

            if ($nextStatus) {
                $found = $conflicts->findAssignmentConflicts(
                    $locked,
                    (int) $locked->dosen_id,
                    (int) $locked->kelas_id,
                    (string) $locked->tahun_ajaran,
                    (string) $locked->semester,
                    'Aktivasi penugasan'
                );

                if ($found !== []) {
                    return [
                        'ok' => false,
                        'messages' => $found,
                        'status' => $locked->is_active,
                    ];
                }
            }

            $locked->update(['is_active' => $nextStatus]);

            return [
                'ok' => true,
                'messages' => [],
                'status' => $nextStatus,
            ];
        });

        if (! $result['ok']) {
            return back()->with(
                'warning',
                'Penugasan tidak dapat diaktifkan kembali karena bentrok jadwal: '.implode(' ', $result['messages'])
            );
        }

        $label = $result['status'] ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('status', "Penugasan berhasil {$label}.");
    }

    public function destroy(KelasMataKuliah $penugasan): RedirectResponse
    {
        $hasHistory = $penugasan->hasSesiPresensi()
            || $penugasan->pengajuanIzin()->exists()
            || $penugasan->peserta()->exists()
            || $penugasan->jadwal()->withTrashed()->exists();

        if ($hasHistory) {
            return back()->with('warning', 'Penugasan tidak dapat dihapus karena sudah memiliki jadwal, peserta kelas, izin, atau riwayat presensi. Silakan nonaktifkan saja.');
        }

        $penugasan->delete();

        return redirect()
            ->route('admin.penugasan.index')
            ->with('status', 'Penugasan dosen berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(KelasMataKuliah $penugasan): array
    {
        return [
            'penugasan' => $penugasan,
            'terkunci' => $penugasan->exists && $penugasan->hasSesiPresensi(),
            'kelasList' => Kelas::query()->with('programStudi')->orderByDesc('is_active')->orderBy('nama')->get(),
            'mataKuliahList' => MataKuliah::query()->with('programStudi')->orderByDesc('is_active')->orderBy('nama')->get(),
            'dosenList' => Dosen::query()->orderBy('nama_lengkap')->get(),
        ];
    }
}
