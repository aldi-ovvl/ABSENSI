@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="ujmk-lg">
    <div class="ujmk-lbrand">
        <div class="ujmk-lb">
            <b>UJMK</b>
            <div>
                <strong>PRESENSI UJMK</strong>
                <span>Sistem Informasi Presensi Mahasiswa</span>
            </div>
        </div>

        <svg xmlns="http://www.w3.org/2000/svg" class="ujmk-art" viewBox="0 0 420 260" role="img" aria-label="Ilustrasi presensi perkuliahan">
            <ellipse cx="210" cy="240" rx="170" ry="12" fill="#000" opacity=".12"></ellipse>
            <rect x="80" y="60" width="260" height="160" rx="16" fill="#fff" opacity=".96"></rect>
            <rect x="56" y="220" width="308" height="14" rx="7" fill="#F0CDD7"></rect>
            <rect x="100" y="80" width="90" height="10" rx="5" fill="#8A1538"></rect>
            <g fill="#FBEFF2">
                <rect x="100" y="106" width="220" height="28" rx="9"></rect>
                <rect x="100" y="142" width="220" height="28" rx="9"></rect>
                <rect x="100" y="178" width="220" height="28" rx="9"></rect>
            </g>
            <g fill="none" stroke="#1E9E5A" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M112 120l6 6 10-11M112 156l6 6 10-11"></path>
            </g>
            <g fill="#E0A6B7">
                <rect x="142" y="116" width="120" height="8" rx="4"></rect>
                <rect x="142" y="152" width="92" height="8" rx="4"></rect>
                <rect x="142" y="188" width="104" height="8" rx="4"></rect>
            </g>
            <path d="M330 20l62 24-62 24-62-24z" fill="#4A0B1F"></path>
            <path d="M298 58v20c16 14 48 14 64 0V58l-32 12z" fill="#6E1430"></path>
            <path d="M386 46v30" stroke="#FFD36B" stroke-width="4" stroke-linecap="round"></path>
            <g>
                <rect x="24" y="30" width="86" height="80" rx="16" fill="#C75B7D"></rect>
                <g fill="#fff">
                    <rect x="40" y="46" width="54" height="10" rx="4"></rect>
                    <circle cx="48" cy="72" r="5"></circle>
                    <circle cx="67" cy="72" r="5"></circle>
                    <circle cx="86" cy="72" r="5"></circle>
                    <circle cx="48" cy="92" r="5"></circle>
                    <circle cx="67" cy="92" r="5"></circle>
                </g>
            </g>
        </svg>

        <h2>Kehadiran kuliah yang tercatat rapi dan mudah dipantau.</h2>
    </div>

    <div class="ujmk-lside">
        <form method="POST" action="{{ route('login.store') }}" class="ujmk-lcard" novalidate>
            @csrf

            <div>
                <p class="ujmk-hai">Selamat Datang</p>
                <h1>Masuk ke PRESENSI UJMK</h1>
                <p class="ujmk-sub">Gunakan username, NIM, atau NIDN Anda untuk masuk sesuai peran akun.</p>
            </div>

            @if (session('status'))
                <div class="ujmk-okbox" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="ujmk-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <div>
                <label class="ujmk-lbl" for="username">Username / NIM / NIDN</label>
                <div class="ujmk-inw {{ $errors->has('username') ? 'bad' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0"></path>
                    </svg>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username') }}"
                        placeholder="Masukkan username, NIM, atau NIDN"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>
                @error('username')
                    <p class="ujmk-err">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="ujmk-lbl" for="password">Kata sandi</label>
                <div class="ujmk-inw {{ $errors->has('password') ? 'bad' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 11h12v10H6zM8 11V8a4 4 0 018 0v3"></path>
                    </svg>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Masukkan kata sandi"
                        autocomplete="current-password"
                        required
                    >
                    <button type="button" class="ujmk-eye" data-toggle-password="password" aria-label="Tampilkan kata sandi">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 12c2-4 5-6 9-6s7 2 9 6c-2 4-5 6-9 6s-7-2-9-6zM12 15a3 3 0 100-6 3 3 0 000 6z"></path>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="ujmk-err">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <label class="form-check-label small" for="remember">Ingat sesi saya</label>
            </div>

            <button type="submit" class="ujmk-masuk">Masuk</button>

            <p class="ujmk-sub text-center small">Lupa kata sandi? Hubungi admin program studi.</p>
        </form>
    </div>
</div>
@endsection
