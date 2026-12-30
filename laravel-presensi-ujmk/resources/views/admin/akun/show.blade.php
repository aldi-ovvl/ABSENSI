@extends('layouts.app')

@section('title', 'Detail Akun Pengguna')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>{{ $akun->name }}</h1>
            <p class="ujmk-sub">{{ $akun->username }} · Role {{ ucfirst($akun->role) }}</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.akun.edit', $akun) }}" class="ujmk-btn ujmk-btn-primary">Edit Akun</a>
        @if ((int) auth()->id() !== (int) $akun->id)
            <form method="POST" action="{{ route('admin.akun.toggle-status', $akun) }}" onsubmit="return confirm('Ubah status aktif akun ini?')">
                @csrf
                @method('PATCH')
                <button type="submit" class="ujmk-btn {{ $akun->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                    {{ $akun->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            </form>
        @endif
        <a href="{{ route('admin.akun.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>Username</small><strong>{{ $akun->username }}</strong></div>
        <div class="ujmk-detail-item"><small>Nama Tampilan</small><strong>{{ $akun->name }}</strong></div>
        <div class="ujmk-detail-item"><small>Email</small><strong>{{ $akun->email ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Role</small><span class="ujmk-status-pill {{ $akun->role }}">{{ ucfirst($akun->role) }}</span></div>
        <div class="ujmk-detail-item"><small>Status Akun</small><span class="ujmk-status-pill {{ $akun->is_active ? 'aktif' : 'nonaktif' }}">{{ $akun->is_active ? 'Aktif' : 'Nonaktif' }}</span></div>
        <div class="ujmk-detail-item">
            <small>Status Kata Sandi</small>
            <strong>{{ $akun->must_change_password ? 'Wajib ganti pada login berikutnya' : 'Sudah diperbarui' }}</strong>
        </div>
        <div class="ujmk-detail-item"><small>Login Terakhir</small><strong>{{ $akun->last_login_at?->format('d/m/Y H:i') ?: 'Belum pernah' }}</strong></div>
        <div class="ujmk-detail-item">
            <small>Profil Terhubung</small>
            @if ($akun->dosen)
                <a href="{{ route('admin.dosen.show', $akun->dosen) }}" class="fw-bold text-decoration-none" style="color:var(--ujmk-maroon);">Dosen: {{ $akun->dosen->nama_gelar }}</a>
            @elseif ($akun->mahasiswa)
                <a href="{{ route('admin.mahasiswa.show', $akun->mahasiswa) }}" class="fw-bold text-decoration-none" style="color:var(--ujmk-maroon);">Mahasiswa: {{ $akun->mahasiswa->nim }} — {{ $akun->mahasiswa->nama_lengkap }}</a>
            @else
                <strong>Tidak ada</strong>
            @endif
        </div>
    </div>
</div>

<div class="ujmk-card">
    <h2>Reset Kata Sandi</h2>
    <p class="small text-muted">Masukkan kata sandi sementara baru (minimal 8 karakter, kombinasi huruf dan angka). Kata sandi disimpan dalam bentuk hash, tidak akan ditampilkan ulang, dan pengguna wajib menggantinya saat login berikutnya.</p>
    <form method="POST" action="{{ route('admin.akun.reset-password', $akun) }}" class="row g-3 align-items-end" onsubmit="return confirm('Reset kata sandi akun ini?')">
        @csrf
        @method('PATCH')
        <div class="col-12 col-md-4">
            <label for="reset_password" class="ujmk-lbl">Kata Sandi Baru</label>
            <input id="reset_password" type="password" name="password" class="ujmk-input @error('password') is-invalid @enderror" autocomplete="new-password" required>
            @error('password')<div class="ujmk-err">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="reset_password_confirmation" class="ujmk-lbl">Konfirmasi Kata Sandi Baru</label>
            <input id="reset_password_confirmation" type="password" name="password_confirmation" class="ujmk-input" autocomplete="new-password" required>
        </div>
        <div class="col-12 col-md-4">
            <button type="submit" class="ujmk-btn ujmk-btn-primary w-100">Reset Kata Sandi</button>
        </div>
    </form>
</div>

@if ((int) auth()->id() !== (int) $akun->id)
    <div class="ujmk-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-1 text-danger">Hapus Akun</h2>
                <p class="small text-muted">Akun dengan aktivitas akademik atau riwayat presensi akan otomatis ditolak dari penghapusan.</p>
            </div>
            <form method="POST" action="{{ route('admin.akun.destroy', $akun) }}" onsubmit="return confirm('Coba hapus akun ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ujmk-btn ujmk-btn-danger">Hapus</button>
            </form>
        </div>
    </div>
@endif
@endsection
