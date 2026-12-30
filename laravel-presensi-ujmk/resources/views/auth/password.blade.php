@extends('layouts.app')

@section('title', 'Ubah Kata Sandi')

@section('content')
<div class="ujmk-rhead">
    <div class="ujmk-rico">
        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 11h12v10H6zM8 11V8a4 4 0 018 0v3"></path>
        </svg>
    </div>
    <div>
        <h1>Ubah Kata Sandi</h1>
        <p class="ujmk-sub">Perbarui kata sandi akun Anda secara berkala untuk menjaga keamanan.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <form method="POST" action="{{ route('password.update') }}" class="ujmk-card" novalidate>
            @csrf
            @method('PUT')

            <h2>Formulir Kata Sandi</h2>

            @if (auth()->user()->must_change_password)
                <div class="ujmk-alert" role="alert">
                    Anda masih menggunakan kata sandi awal. Wajib mengganti kata sandi sebelum mengakses dashboard.
                </div>
            @endif

            @if ($errors->any())
                <div class="ujmk-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <div>
                <label class="ujmk-lbl" for="current_password">Kata sandi saat ini</label>
                <div class="ujmk-inw {{ $errors->has('current_password') ? 'bad' : '' }}">
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                    <button type="button" class="ujmk-eye" data-toggle-password="current_password" aria-label="Tampilkan kata sandi">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 12c2-4 5-6 9-6s7 2 9 6c-2 4-5 6-9 6s-7-2-9-6zM12 15a3 3 0 100-6 3 3 0 000 6z"></path>
                        </svg>
                    </button>
                </div>
                @error('current_password')
                    <p class="ujmk-err">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="ujmk-lbl" for="new_password">Kata sandi baru</label>
                <div class="ujmk-inw {{ $errors->has('password') ? 'bad' : '' }}">
                    <input id="new_password" name="password" type="password" autocomplete="new-password" required placeholder="Minimal 8 karakter (huruf dan angka)">
                    <button type="button" class="ujmk-eye" data-toggle-password="new_password" aria-label="Tampilkan kata sandi">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 12c2-4 5-6 9-6s7 2 9 6c-2 4-5 6-9 6s-7-2-9-6zM12 15a3 3 0 100-6 3 3 0 000 6z"></path>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="ujmk-err">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="ujmk-lbl" for="password_confirmation">Konfirmasi kata sandi baru</label>
                <div class="ujmk-inw">
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Kata Sandi</button>
                @unless (auth()->user()->must_change_password)
                    <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="ujmk-btn">Kembali</a>
                @endunless
            </div>
        </form>
    </div>
</div>
@endsection
