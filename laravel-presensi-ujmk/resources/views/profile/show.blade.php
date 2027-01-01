@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0"></path>
            </svg>
        </div>
        <div>
            <h1>Profil Saya</h1>
            <p class="ujmk-sub">Lihat informasi akun Anda serta perbarui alamat email dan foto profil.</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('password.edit') }}" class="ujmk-btn">Ubah Password</a>
        <a href="{{ route($user->dashboardRoute()) }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

@include('admin.partials.errors')

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="ujmk-card">
            <div class="d-flex align-items-center gap-3">
                @if ($user->avatar_path)
                    <img src="{{ route('profile.avatar') }}" alt="Foto profil {{ $user->name }}" class="rounded-circle object-fit-cover border" style="width:76px;height:76px;border-color:#F0CDD7!important;">
                @else
                    <div class="ujmk-av" style="width:76px;height:76px;font-size:24px;">{{ $user->initials() }}</div>
                @endif
                <div>
                    <h2 class="mb-1">{{ $user->name }}</h2>
                    <span class="ujmk-status-pill {{ $user->role }}">{{ ucfirst($user->role) }}</span>
                </div>
            </div>

            <div class="ujmk-detail-grid mt-2">
                <div class="ujmk-detail-item"><small>Username (Terkunci)</small><strong>{{ $user->username }}</strong></div>
                <div class="ujmk-detail-item"><small>Nama Lengkap (Terkunci)</small><strong>{{ $user->name }}</strong></div>
                <div class="ujmk-detail-item"><small>Peran Akun (Terkunci)</small><strong>{{ ucfirst($user->role) }}</strong></div>
                <div class="ujmk-detail-item"><small>Email Saat Ini</small><strong>{{ $user->email ?: '-' }}</strong></div>

                @if ($dosen)
                    <div class="ujmk-detail-item"><small>NIDN (Terkunci)</small><strong>{{ $dosen->nidn ?: '-' }}</strong></div>
                    <div class="ujmk-detail-item"><small>Program Studi</small><strong>{{ $dosen->programStudi?->nama ?: '-' }}</strong></div>
                @endif

                @if ($mahasiswa)
                    <div class="ujmk-detail-item"><small>NIM (Terkunci)</small><strong>{{ $mahasiswa->nim ?: '-' }}</strong></div>
                    <div class="ujmk-detail-item"><small>Program Studi</small><strong>{{ $mahasiswa->programStudi?->nama ?: '-' }}</strong></div>
                    <div class="ujmk-detail-item"><small>Kelas</small><strong>{{ $mahasiswa->kelas?->nama ?: '-' }}</strong></div>
                @endif
            </div>

            <p class="small ujmk-sub mb-0">
                Identitas utama seperti username, nama, peran, NIM, dan NIDN hanya dapat dikelola oleh Admin.
            </p>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="ujmk-card">
            <h2>Perbarui Email &amp; Foto Profil</h2>
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="d-flex flex-column gap-3" novalidate>
                @csrf
                @method('PUT')

                <div>
                    <label for="email" class="ujmk-lbl">Alamat Email <span class="text-danger">*</span></label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        maxlength="150"
                        class="ujmk-input @error('email') is-invalid @enderror"
                        required
                    >
                    @error('email')<div class="ujmk-err">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label for="foto" class="ujmk-lbl">Foto Profil (JPG / PNG, maks. 2 MB)</label>
                    <input
                        id="foto"
                        type="file"
                        name="foto"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                        class="ujmk-input @error('foto') is-invalid @enderror"
                    >
                    <div class="small ujmk-sub mt-1">Kosongkan bila tidak ingin mengganti foto profil saat ini.</div>
                    @error('foto')<div class="ujmk-err">{{ $message }}</div>@enderror
                </div>

                <div class="ujmk-actions pt-1">
                    <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
                    <a href="{{ route('password.edit') }}" class="ujmk-btn">Ubah Password</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
