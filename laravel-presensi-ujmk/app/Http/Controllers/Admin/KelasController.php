<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasRequest;
use App\Models\Kelas;
use App\Models\ProgramStudi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $prodiId = (string) $request->query('program_studi_id', '');
        $status = (string) $request->query('status', '');

        $kelasList = Kelas::query()
            ->with('programStudi')
            ->withCount(['mahasiswa', 'penugasanMataKuliah'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%")
                        ->orWhere('tahun_ajaran', 'like', "%{$search}%");
                });
            })
            ->when($prodiId !== '', fn ($q) => $q->where('program_studi_id', (int) $prodiId))
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('angkatan')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $programStudiList = ProgramStudi::query()->orderBy('nama')->get();

        return view('admin.kelas.index', compact('kelasList', 'programStudiList', 'search', 'prodiId', 'status'));
    }

    public function create(): View
    {
        $programStudiList = ProgramStudi::query()->orderByDesc('is_active')->orderBy('nama')->get();
        $kelas = new Kelas([
            'angkatan' => (int) now()->format('Y'),
            'semester_aktif' => 1,
            'tahun_ajaran' => now()->format('Y').'/'.((int) now()->format('Y') + 1),
            'is_active' => true,
        ]);

        return view('admin.kelas.create', compact('kelas', 'programStudiList'));
    }

    public function store(KelasRequest $request): RedirectResponse
    {
        $kelas = Kelas::query()->create($request->validated());

        return redirect()
            ->route('admin.kelas.show', $kelas)
            ->with('status', "Kelas {$kelas->nama} berhasil ditambahkan.");
    }

    public function show(Kelas $kelas): View
    {
        $kelas->load([
            'programStudi',
            'mahasiswa' => fn ($q) => $q->orderBy('nim'),
            'penugasanMataKuliah' => fn ($q) => $q->with(['mataKuliah', 'dosen', 'jadwal'])->orderByDesc('tahun_ajaran'),
        ]);

        return view('admin.kelas.show', compact('kelas'));
    }

    public function edit(Kelas $kelas): View
    {
        $programStudiList = ProgramStudi::query()->orderByDesc('is_active')->orderBy('nama')->get();

        return view('admin.kelas.edit', compact('kelas', 'programStudiList'));
    }

    public function update(KelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $kelas->update($request->validated());

        return redirect()
            ->route('admin.kelas.show', $kelas)
            ->with('status', "Kelas {$kelas->nama} berhasil diperbarui.");
    }

    public function toggleStatus(Kelas $kelas): RedirectResponse
    {
        $nextStatus = ! $kelas->is_active;
        $kelas->update(['is_active' => $nextStatus]);

        $label = $nextStatus ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('status', "Kelas {$kelas->nama} berhasil {$label}.");
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        $hasHistory = $kelas->mahasiswa()->exists()
            || $kelas->penugasanMataKuliah()->withTrashed()->exists();

        if ($hasHistory) {
            return back()->with('warning', 'Kelas tidak dapat dihapus karena masih memiliki data mahasiswa atau riwayat akademik/presensi. Silakan nonaktifkan saja.');
        }

        $nama = $kelas->nama;
        $kelas->delete();

        return redirect()
            ->route('admin.kelas.index')
            ->with('status', "Kelas {$nama} berhasil dihapus.");
    }
}
