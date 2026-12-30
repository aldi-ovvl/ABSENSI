<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserResetPasswordRequest;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->with(['dosen', 'mahasiswa'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('username', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($role, [User::ROLE_ADMIN, User::ROLE_DOSEN, User::ROLE_MAHASISWA], true), fn ($q) => $q->where('role', $role))
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.akun.index', compact('users', 'search', 'role', 'status'));
    }

    public function create(): View
    {
        $akun = new User([
            'role' => User::ROLE_MAHASISWA,
            'is_active' => true,
        ]);

        return view('admin.akun.create', $this->profileOptions($akun));
    }

    public function store(UserStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated) {
            $user = User::query()->create([
                'username' => $validated['username'],
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'is_active' => $validated['is_active'],
                'must_change_password' => true,
            ]);

            if ($user->role === User::ROLE_DOSEN && ! empty($validated['dosen_id'])) {
                Dosen::query()->whereKey((int) $validated['dosen_id'])->update(['user_id' => $user->id]);
            }

            if ($user->role === User::ROLE_MAHASISWA && ! empty($validated['mahasiswa_id'])) {
                Mahasiswa::query()->whereKey((int) $validated['mahasiswa_id'])->update(['user_id' => $user->id]);
            }

            return $user;
        });

        // Kata sandi tidak pernah ditampilkan ulang dalam flash message atau respons.
        return redirect()
            ->route('admin.akun.show', $user)
            ->with('status', "Akun {$user->username} berhasil dibuat. Pengguna wajib mengganti kata sandi saat login pertama.");
    }

    public function show(User $akun): View
    {
        $akun->load(['dosen.programStudi', 'mahasiswa.programStudi', 'mahasiswa.kelas']);

        return view('admin.akun.show', compact('akun'));
    }

    public function edit(User $akun): View
    {
        $akun->load(['dosen', 'mahasiswa']);

        return view('admin.akun.edit', $this->profileOptions($akun));
    }

    public function update(UserUpdateRequest $request, User $akun): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($akun, $validated) {
            $akun->update([
                'username' => $validated['username'],
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'role' => $validated['role'],
                'is_active' => $validated['is_active'],
            ]);

            // Lepaskan tautan profil sebelumnya jika tidak lagi sesuai.
            $targetDosenId = $validated['role'] === User::ROLE_DOSEN ? ($validated['dosen_id'] ?? null) : null;
            $targetMhsId = $validated['role'] === User::ROLE_MAHASISWA ? ($validated['mahasiswa_id'] ?? null) : null;

            Dosen::query()
                ->where('user_id', $akun->id)
                ->when($targetDosenId, fn ($q) => $q->whereKeyNot((int) $targetDosenId))
                ->update(['user_id' => null]);

            Mahasiswa::query()
                ->where('user_id', $akun->id)
                ->when($targetMhsId, fn ($q) => $q->whereKeyNot((int) $targetMhsId))
                ->update(['user_id' => null]);

            if ($targetDosenId) {
                Dosen::query()->whereKey((int) $targetDosenId)->update(['user_id' => $akun->id]);
            }

            if ($targetMhsId) {
                Mahasiswa::query()->whereKey((int) $targetMhsId)->update(['user_id' => $akun->id]);
            }
        });

        return redirect()
            ->route('admin.akun.show', $akun)
            ->with('status', "Akun {$akun->username} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $akun): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $akun->id) {
            return back()->with('warning', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
        }

        $nextStatus = ! $akun->is_active;
        $akun->update(['is_active' => $nextStatus]);

        $label = $nextStatus ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Akun {$akun->username} berhasil {$label}.");
    }

    public function resetPassword(UserResetPasswordRequest $request, User $akun): RedirectResponse
    {
        $akun->forceFill([
            'password' => Hash::make($request->validated('password')),
            'must_change_password' => true,
            'password_changed_at' => null,
        ])->save();

        // Jangan pernah menampilkan kembali kata sandi hasil reset.
        return redirect()
            ->route('admin.akun.show', $akun)
            ->with('status', "Kata sandi akun {$akun->username} berhasil direset. Pengguna wajib menggantinya pada login berikutnya.");
    }

    public function destroy(Request $request, User $akun): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $akun->id) {
            return back()->with('warning', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $hasAcademicActivity = $akun->koreksiPresensi()->exists()
            || $akun->tinjauanIzin()->exists()
            || $akun->pengaturanDiubah()->exists()
            || ($akun->dosen && ($akun->dosen->penugasanMataKuliah()->withTrashed()->exists() || $akun->dosen->sesiPresensi()->exists()))
            || ($akun->mahasiswa && ($akun->mahasiswa->presensi()->exists() || $akun->mahasiswa->pesertaKelas()->exists() || $akun->mahasiswa->pengajuanIzin()->exists()));

        if ($hasAcademicActivity) {
            return back()->with('warning', 'Akun tidak dapat dihapus karena terhubung dengan aktivitas akademik atau riwayat presensi. Silakan nonaktifkan akun saja.');
        }

        DB::transaction(function () use ($akun) {
            Dosen::query()->where('user_id', $akun->id)->update(['user_id' => null]);
            Mahasiswa::query()->where('user_id', $akun->id)->update(['user_id' => null]);
            $akun->delete();
        });

        return redirect()
            ->route('admin.akun.index')
            ->with('status', "Akun {$akun->username} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function profileOptions(User $akun): array
    {
        $dosenList = Dosen::query()
            ->where(function ($q) use ($akun) {
                $q->whereNull('user_id');
                if ($akun->exists) {
                    $q->orWhere('user_id', $akun->id);
                }
            })
            ->orderBy('nama_lengkap')
            ->get();

        $mahasiswaList = Mahasiswa::query()
            ->where(function ($q) use ($akun) {
                $q->whereNull('user_id');
                if ($akun->exists) {
                    $q->orWhere('user_id', $akun->id);
                }
            })
            ->orderBy('nim')
            ->get();

        return compact('akun', 'dosenList', 'mahasiswaList');
    }
}
