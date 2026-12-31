<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MahasiswaRequest;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\User;
use App\Services\AttendanceCalculationService;
use App\Services\SesiPresensiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $prodiId = (string) $request->query('program_studi_id', '');
        $kelasId = (string) $request->query('kelas_id', '');
        $status = (string) $request->query('status', '');

        $mahasiswaList = Mahasiswa::query()
            ->with(['programStudi', 'kelas', 'user'])
            ->withCount(['presensi', 'pesertaKelas'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($prodiId !== '', fn ($q) => $q->where('program_studi_id', (int) $prodiId))
            ->when($kelasId !== '', fn ($q) => $q->where('kelas_id', (int) $kelasId))
            ->when(in_array($status, ['aktif', 'cuti', 'lulus', 'nonaktif'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('nim')
            ->paginate(10)
            ->withQueryString();

        $programStudiList = ProgramStudi::query()->orderBy('nama')->get();
        $kelasList = Kelas::query()
            ->when($prodiId !== '', fn ($q) => $q->where('program_studi_id', (int) $prodiId))
            ->orderBy('nama')
            ->get();

        return view('admin.mahasiswa.index', compact(
            'mahasiswaList',
            'programStudiList',
            'kelasList',
            'search',
            'prodiId',
            'kelasId',
            'status'
        ));
    }

    public function create(): View
    {
        $programStudiList = ProgramStudi::query()->orderByDesc('is_active')->orderBy('nama')->get();
        $kelasList = Kelas::query()->with('programStudi')->orderByDesc('is_active')->orderBy('nama')->get();
        $availableUsers = User::query()
            ->where('role', User::ROLE_MAHASISWA)
            ->doesntHave('mahasiswa')
            ->orderBy('username')
            ->get();

        $mahasiswa = new Mahasiswa([
            'angkatan' => (int) now()->format('Y'),
            'semester' => 1,
            'status' => 'aktif',
        ]);

        return view('admin.mahasiswa.create', compact('mahasiswa', 'programStudiList', 'kelasList', 'availableUsers'));
    }

    public function store(MahasiswaRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $mahasiswa = DB::transaction(function () use ($validated, $request) {
            $userId = $validated['user_id'] ?? null;

            if ($request->boolean('buat_akun')) {
                $user = User::query()->create([
                    'username' => $validated['username'] ?: $validated['nim'],
                    'name' => $validated['nama_lengkap'],
                    'email' => $validated['email'] ?? null,
                    'password' => Hash::make($validated['password']),
                    'role' => User::ROLE_MAHASISWA,
                    'is_active' => $validated['status'] === 'aktif',
                    'must_change_password' => true,
                ]);
                $userId = $user->id;
            }

            return Mahasiswa::query()->create([
                'user_id' => $userId,
                'program_studi_id' => $validated['program_studi_id'],
                'kelas_id' => $validated['kelas_id'] ?? null,
                'nim' => $validated['nim'],
                'nama_lengkap' => $validated['nama_lengkap'],
                'email' => $validated['email'] ?? null,
                'no_hp' => $validated['no_hp'] ?? null,
                'angkatan' => $validated['angkatan'],
                'semester' => $validated['semester'],
                'status' => $validated['status'],
            ]);
        });

        $msg = "Data mahasiswa {$mahasiswa->nama_lengkap} ({$mahasiswa->nim}) berhasil ditambahkan.";
        if ($request->boolean('buat_akun')) {
            $msg .= ' Akun login telah dibuat dan pengguna wajib mengganti kata sandi saat login pertama.';
        }

        return redirect()
            ->route('admin.mahasiswa.show', $mahasiswa)
            ->with('status', $msg);
    }

    public function show(
        Mahasiswa $mahasiswa,
        SesiPresensiService $sesiService,
        AttendanceCalculationService $calculator
    ): View {
        $sesiService->closeExpiredSessions();

        $mahasiswa->load([
            'programStudi',
            'kelas',
            'user',
            'pesertaKelas' => fn ($q) => $q->with([
                'kelasMataKuliah.mataKuliah',
                'kelasMataKuliah.kelas',
                'kelasMataKuliah.dosen',
            ])->orderByDesc('created_at'),
            'presensi' => fn ($q) => $q->with([
                'sesi.jadwal.kelasMataKuliah.mataKuliah',
            ])->latest('created_at')->limit(15),
        ]);

        $kehadiran = $calculator->calculateForMahasiswa($mahasiswa);
        $totalPresensi = $mahasiswa->presensi()->count();
        $totalHadir = $kehadiran['H'];
        $persentase = $kehadiran['persentase'];
        $persentaseFormatted = $kehadiran['persentase_formatted'];

        return view('admin.mahasiswa.show', compact(
            'mahasiswa',
            'kehadiran',
            'totalPresensi',
            'totalHadir',
            'persentase',
            'persentaseFormatted'
        ));
    }

    public function edit(Mahasiswa $mahasiswa): View
    {
        $programStudiList = ProgramStudi::query()->orderByDesc('is_active')->orderBy('nama')->get();
        $kelasList = Kelas::query()->with('programStudi')->orderByDesc('is_active')->orderBy('nama')->get();
        $availableUsers = User::query()
            ->where('role', User::ROLE_MAHASISWA)
            ->where(function ($q) use ($mahasiswa) {
                $q->doesntHave('mahasiswa');
                if ($mahasiswa->user_id) {
                    $q->orWhere('id', $mahasiswa->user_id);
                }
            })
            ->orderBy('username')
            ->get();

        return view('admin.mahasiswa.edit', compact('mahasiswa', 'programStudiList', 'kelasList', 'availableUsers'));
    }

    public function update(MahasiswaRequest $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($mahasiswa, $validated) {
            $mahasiswa->update([
                'user_id' => $validated['user_id'] ?? null,
                'program_studi_id' => $validated['program_studi_id'],
                'kelas_id' => $validated['kelas_id'] ?? null,
                'nim' => $validated['nim'],
                'nama_lengkap' => $validated['nama_lengkap'],
                'email' => $validated['email'] ?? null,
                'no_hp' => $validated['no_hp'] ?? null,
                'angkatan' => $validated['angkatan'],
                'semester' => $validated['semester'],
                'status' => $validated['status'],
            ]);
        });

        return redirect()
            ->route('admin.mahasiswa.show', $mahasiswa)
            ->with('status', "Data mahasiswa {$mahasiswa->nama_lengkap} berhasil diperbarui.");
    }

    public function toggleStatus(Mahasiswa $mahasiswa): RedirectResponse
    {
        $nextStatus = $mahasiswa->status === 'nonaktif' ? 'aktif' : 'nonaktif';
        $shouldActive = $nextStatus === 'aktif';

        DB::transaction(function () use ($mahasiswa, $nextStatus, $shouldActive) {
            $mahasiswa->update(['status' => $nextStatus]);

            if ($mahasiswa->user_id) {
                $user = User::query()
                    ->whereKey($mahasiswa->user_id)
                    ->lockForUpdate()
                    ->first();

                if ($user && $user->isMahasiswa()) {
                    $user->update(['is_active' => $shouldActive]);
                }
            }
        });

        $label = $shouldActive ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('status', "Mahasiswa {$mahasiswa->nama_lengkap} berhasil {$label}.");
    }

    public function destroy(Mahasiswa $mahasiswa): RedirectResponse
    {
        $hasHistory = $mahasiswa->presensi()->exists()
            || $mahasiswa->pengajuanIzin()->exists()
            || $mahasiswa->pesertaKelas()->exists();

        if ($hasHistory) {
            return back()->with('warning', 'Data mahasiswa tidak dapat dihapus karena memiliki riwayat kepesertaan kelas, izin, atau presensi. Silakan nonaktifkan statusnya.');
        }

        $nama = $mahasiswa->nama_lengkap;
        $mahasiswa->delete();

        return redirect()
            ->route('admin.mahasiswa.index')
            ->with('status', "Data mahasiswa {$nama} berhasil dihapus.");
    }
}
