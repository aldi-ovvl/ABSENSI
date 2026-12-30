<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProgramStudiRequest;
use App\Models\ProgramStudi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramStudiController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $jenjang = (string) $request->query('jenjang', '');
        $status = (string) $request->query('status', '');

        $programStudiList = ProgramStudi::query()
            ->withCount(['kelas', 'mahasiswa', 'dosen', 'mataKuliah'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%")
                        ->orWhere('fakultas', 'like', "%{$search}%");
                });
            })
            ->when(in_array($jenjang, ['D3', 'D4', 'S1', 'S2', 'S3'], true), fn ($q) => $q->where('jenjang', $jenjang))
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.program-studi.index', compact('programStudiList', 'search', 'jenjang', 'status'));
    }

    public function create(): View
    {
        return view('admin.program-studi.create', [
            'programStudi' => new ProgramStudi(['jenjang' => 'S1', 'is_active' => true]),
        ]);
    }

    public function store(ProgramStudiRequest $request): RedirectResponse
    {
        $prodi = ProgramStudi::query()->create($request->validated());

        return redirect()
            ->route('admin.program-studi.show', $prodi)
            ->with('status', "Program studi {$prodi->nama} berhasil ditambahkan.");
    }

    public function show(ProgramStudi $programStudi): View
    {
        $programStudi->loadCount(['kelas', 'mahasiswa', 'dosen', 'mataKuliah']);
        $kelasList = $programStudi->kelas()->withCount('mahasiswa')->orderBy('nama')->get();
        $mataKuliahList = $programStudi->mataKuliah()->orderBy('semester_rekomendasi')->orderBy('nama')->get();

        return view('admin.program-studi.show', compact('programStudi', 'kelasList', 'mataKuliahList'));
    }

    public function edit(ProgramStudi $programStudi): View
    {
        return view('admin.program-studi.edit', compact('programStudi'));
    }

    public function update(ProgramStudiRequest $request, ProgramStudi $programStudi): RedirectResponse
    {
        $programStudi->update($request->validated());

        return redirect()
            ->route('admin.program-studi.show', $programStudi)
            ->with('status', "Program studi {$programStudi->nama} berhasil diperbarui.");
    }

    public function toggleStatus(ProgramStudi $programStudi): RedirectResponse
    {
        $nextStatus = ! $programStudi->is_active;
        $programStudi->update(['is_active' => $nextStatus]);

        $label = $nextStatus ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('status', "Program studi {$programStudi->nama} berhasil {$label}.");
    }

    public function destroy(ProgramStudi $programStudi): RedirectResponse
    {
        $hasRelations = $programStudi->kelas()->exists()
            || $programStudi->mahasiswa()->exists()
            || $programStudi->dosen()->exists()
            || $programStudi->mataKuliah()->exists();

        if ($hasRelations) {
            return back()->with('warning', 'Program studi tidak dapat dihapus karena masih memiliki relasi data akademik. Silakan nonaktifkan saja agar riwayat tetap terjaga.');
        }

        $nama = $programStudi->nama;
        $programStudi->delete();

        return redirect()
            ->route('admin.program-studi.index')
            ->with('status', "Program studi {$nama} berhasil dihapus.");
    }
}
