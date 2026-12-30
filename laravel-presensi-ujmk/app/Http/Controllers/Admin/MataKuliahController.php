<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MataKuliahRequest;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MataKuliahController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $prodiId = (string) $request->query('program_studi_id', '');
        $status = (string) $request->query('status', '');

        $mataKuliahList = MataKuliah::query()
            ->with('programStudi')
            ->withCount('penugasanKelas')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%");
                });
            })
            ->when($prodiId !== '', fn ($q) => $q->where('program_studi_id', (int) $prodiId))
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderBy('semester_rekomendasi')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $programStudiList = ProgramStudi::query()->orderBy('nama')->get();

        return view('admin.mata-kuliah.index', compact('mataKuliahList', 'programStudiList', 'search', 'prodiId', 'status'));
    }

    public function create(): View
    {
        $programStudiList = ProgramStudi::query()->orderByDesc('is_active')->orderBy('nama')->get();
        $mataKuliah = new MataKuliah([
            'sks' => 3,
            'semester_rekomendasi' => 1,
            'is_active' => true,
        ]);

        return view('admin.mata-kuliah.create', compact('mataKuliah', 'programStudiList'));
    }

    public function store(MataKuliahRequest $request): RedirectResponse
    {
        $mk = MataKuliah::query()->create($request->validated());

        return redirect()
            ->route('admin.mata-kuliah.show', $mk)
            ->with('status', "Mata kuliah {$mk->nama} berhasil ditambahkan.");
    }

    public function show(MataKuliah $mataKuliah): View
    {
        $mataKuliah->load([
            'programStudi',
            'penugasanKelas' => fn ($q) => $q->with(['kelas', 'dosen', 'jadwal'])->orderByDesc('tahun_ajaran'),
        ]);

        return view('admin.mata-kuliah.show', compact('mataKuliah'));
    }

    public function edit(MataKuliah $mataKuliah): View
    {
        $programStudiList = ProgramStudi::query()->orderByDesc('is_active')->orderBy('nama')->get();

        return view('admin.mata-kuliah.edit', compact('mataKuliah', 'programStudiList'));
    }

    public function update(MataKuliahRequest $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $mataKuliah->update($request->validated());

        return redirect()
            ->route('admin.mata-kuliah.show', $mataKuliah)
            ->with('status', "Mata kuliah {$mataKuliah->nama} berhasil diperbarui.");
    }

    public function toggleStatus(MataKuliah $mataKuliah): RedirectResponse
    {
        $nextStatus = ! $mataKuliah->is_active;
        $mataKuliah->update(['is_active' => $nextStatus]);

        $label = $nextStatus ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('status', "Mata kuliah {$mataKuliah->nama} berhasil {$label}.");
    }

    public function destroy(MataKuliah $mataKuliah): RedirectResponse
    {
        if ($mataKuliah->penugasanKelas()->withTrashed()->exists()) {
            return back()->with('warning', 'Mata kuliah tidak dapat dihapus karena sudah digunakan pada penugasan kelas atau riwayat presensi. Silakan nonaktifkan saja.');
        }

        $nama = $mataKuliah->nama;
        $mataKuliah->delete();

        return redirect()
            ->route('admin.mata-kuliah.index')
            ->with('status', "Mata kuliah {$nama} berhasil dihapus.");
    }
}
