@extends('layouts.app')

@section('title', 'Akun Pengguna')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6zM9 12l2 2 4-4"></path>
            </svg>
        </div>
        <div>
            <h1>Akun Pengguna</h1>
            <p class="ujmk-sub">Kelola akun Admin, Dosen, dan Mahasiswa, aktivasi, serta reset kata sandi aman.</p>
        </div>
    </div>
    <a href="{{ route('admin.akun.create') }}" class="ujmk-btn ujmk-btn-primary">+ Tambah Akun</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.akun.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="q" class="ujmk-lbl">Cari Username / Nama / Email</label>
            <input id="q" type="text" name="q" value="{{ $search }}" class="ujmk-input" placeholder="Contoh: admin atau 24TI087">
        </div>
        <div>
            <label for="role" class="ujmk-lbl">Role</label>
            <select id="role" name="role" class="ujmk-select">
                <option value="">Semua Role</option>
                <option value="admin" @selected($role === 'admin')>Admin</option>
                <option value="dosen" @selected($role === 'dosen')>Dosen</option>
                <option value="mahasiswa" @selected($role === 'mahasiswa')>Mahasiswa</option>
            </select>
        </div>
        <div>
            <label for="status" class="ujmk-lbl">Status</label>
            <select id="status" name="status" class="ujmk-select">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('admin.akun.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Nama / Email</th>
                    <th>Role</th>
                    <th>Profil Terkait</th>
                    <th>Status</th>
                    <th>Sandi Awal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $akun)
                    <tr>
                        <td class="fw-bold">{{ $akun->username }}</td>
                        <td>
                            <a href="{{ route('admin.akun.show', $akun) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $akun->name }}</a>
                            <div class="small text-muted">{{ $akun->email ?: '-' }}</div>
                        </td>
                        <td><span class="ujmk-status-pill {{ $akun->role }}">{{ ucfirst($akun->role) }}</span></td>
                        <td class="small">
                            @if ($akun->dosen)
                                Dosen: {{ $akun->dosen->nidn ?: $akun->dosen->nama_lengkap }}
                            @elseif ($akun->mahasiswa)
                                Mhs: {{ $akun->mahasiswa->nim }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td><span class="ujmk-status-pill {{ $akun->is_active ? 'aktif' : 'nonaktif' }}">{{ $akun->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="small">
                            @if ($akun->must_change_password)
                                <span class="ujmk-status-pill cuti">Wajib Ganti</span>
                            @else
                                <span class="text-muted">Sudah diganti</span>
                            @endif
                        </td>
                        <td>
                            <div class="ujmk-actions">
                                <a href="{{ route('admin.akun.show', $akun) }}" class="ujmk-btn ujmk-btn-sm">Detail</a>
                                <a href="{{ route('admin.akun.edit', $akun) }}" class="ujmk-btn ujmk-btn-sm">Edit</a>
                                @if ((int) auth()->id() !== (int) $akun->id)
                                    <form method="POST" action="{{ route('admin.akun.toggle-status', $akun) }}" onsubmit="return confirm('Ubah status aktif akun ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="ujmk-btn ujmk-btn-sm {{ $akun->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                                            {{ $akun->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada akun pengguna yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $users])
</div>
@endsection
