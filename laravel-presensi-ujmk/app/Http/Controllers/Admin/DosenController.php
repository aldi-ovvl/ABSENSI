<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DosenRequest;
use App\Models\Dosen;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DosenController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $prodiId = (string) $request->query('program_studi_id', '');
        $status = (string) $request->query('status', '');

        $dosenList = Dosen::query()
            ->with(['programStudi', 'user'])
            ->withCount(['penugasanMataKuliah', 'sesiPresensi'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nidn', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($prodiId !== '', fn ($q) => $q->where('program_studi_id', (int) $prodiId))
            ->when(in_array($status, ['aktif', 'cuti', 'nonaktif'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        $programStudiList = ProgramStudi::query()->orderBy('nama')->get();

        return view('admin.dosen.index', compact('dosenList', 'programStudiList', 'search', 'prodiId', 'status'));
    }

    public function create(): View
    {
        $programStudiList = ProgramStudi::query()->orderByDesc('is_active')->orderBy('nama')->get();
        $availableUsers = User::query()
            ->where('role', User::ROLE_DOSEN)
            ->doesntHave('dosen')
            ->orderBy('username')
            ->get();
        $dosen = new Dosen(['status' => 'aktif']);

        return view('admin.dosen.create', compact('dosen', 'programStudiList', 'availableUsers'));
    }

    public function store(DosenRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $dosen = DB::transaction(function () use ($validated, $request) {
            $userId = $validated['user_id'] ?? null;

            if ($request->boolean('buat_akun')) {
                $user = User::query()->create([
                    'username' => $validated['username'] ?: $validated['nidn'],
                    'name' => $validated['nama_lengkap'],
                    'email' => $validated['email'] ?? null,
                    'password' => Hash::make($validated['password']),
                    'role' => User::ROLE_DOSEN,
                    'is_active' => $validated['status'] === 'aktif',
                    'must_change_password' => true,
                ]);
                $userId = $user->id;
            }

            return Dosen::query()->create([
                'user_id' => $userId,
                'program_studi_id' => $validated['program_studi_id'] ?? null,
                'nidn' => $validated['nidn'] ?? null,
                'nip' => $validated['nip'] ?? null,
                'nama_lengkap' => $validated['nama_lengkap'],
                'gelar_depan' => $validated['gelar_depan'] ?? null,
                'gelar_belakang' => $validated['gelar_belakang'] ?? null,
                'email' => $validated['email'] ?? null,
                'no_hp' => $validated['no_hp'] ?? null,
                'status' => $validated['status'],
            ]);
        });

        $msg = "Data dosen {$dosen->nama_gelar} berhasil ditambahkan.";
        if ($request->boolean('buat_akun')) {
            $msg .= ' Akun login telah dibuat dan pengguna wajib mengganti kata sandi saat login pertama.';
        }

        return redirect()
            ->route('admin.dosen.show', $dosen)
            ->with('status', $msg);
    }

    public function show(Dosen $dosen): View
    {
        $dosen->load([
            'programStudi',
            'user',
            'penugasanMataKuliah' => fn ($q) => $q->with(['kelas', 'mataKuliah', 'jadwal'])->orderByDesc('tahun_ajaran'),
        ]);
        $totalSesi = $dosen->sesiPresensi()->count();

        return view('admin.dosen.show', compact('dosen', 'totalSesi'));
    }

    public function edit(Dosen $dosen): View
    {
        $programStudiList = ProgramStudi::query()->orderByDesc('is_active')->orderBy('nama')->get();
        $availableUsers = User::query()
            ->where('role', User::ROLE_DOSEN)
            ->where(function ($q) use ($dosen) {
                $q->doesntHave('dosen');
                if ($dosen->user_id) {
                    $q->orWhere('id', $dosen->user_id);
                }
            })
            ->orderBy('username')
            ->get();

        return view('admin.dosen.edit', compact('dosen', 'programStudiList', 'availableUsers'));
    }

    public function update(DosenRequest $request, Dosen $dosen): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($dosen, $validated) {
            $dosen->update([
                'user_id' => $validated['user_id'] ?? null,
                'program_studi_id' => $validated['program_studi_id'] ?? null,
                'nidn' => $validated['nidn'] ?? null,
                'nip' => $validated['nip'] ?? null,
                'nama_lengkap' => $validated['nama_lengkap'],
                'gelar_depan' => $validated['gelar_depan'] ?? null,
                'gelar_belakang' => $validated['gelar_belakang'] ?? null,
                'email' => $validated['email'] ?? null,
                'no_hp' => $validated['no_hp'] ?? null,
                'status' => $validated['status'],
            ]);
        });

        return redirect()
            ->route('admin.dosen.show', $dosen)
            ->with('status', "Data dosen {$dosen->nama_gelar} berhasil diperbarui.");
    }

    public function toggleStatus(Dosen $dosen): RedirectResponse
    {
        $nextStatus = $dosen->status === 'nonaktif' ? 'aktif' : 'nonaktif';
        $shouldActive = $nextStatus === 'aktif';

        DB::transaction(function () use ($dosen, $nextStatus, $shouldActive) {
            $dosen->update(['status' => $nextStatus]);

            if ($dosen->user_id) {
                $user = User::query()
                    ->whereKey($dosen->user_id)
                    ->lockForUpdate()
                    ->first();

                if ($user && $user->isDosen()) {
                    $user->update(['is_active' => $shouldActive]);
                }
            }
        });

        $label = $shouldActive ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('status', "Dosen {$dosen->nama_gelar} berhasil {$label}.");
    }

    public function destroy(Dosen $dosen): RedirectResponse
    {
        $hasHistory = $dosen->penugasanMataKuliah()->withTrashed()->exists()
            || $dosen->sesiPresensi()->exists();

        if ($hasHistory) {
            return back()->with('warning', 'Data dosen tidak dapat dihapus karena masih memiliki riwayat pengajaran atau sesi presensi. Silakan nonaktifkan statusnya.');
        }

        $nama = $dosen->nama_gelar;
        $dosen->delete();

        return redirect()
            ->route('admin.dosen.index')
            ->with('status', "Data dosen {$nama} berhasil dihapus.");
    }
}
