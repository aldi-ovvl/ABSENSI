@extends('layouts.guest')

@section('title', 'Sesi Telah Berakhir')

@section('content')
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4 px-3">
    <div class="ujmk-card text-center" style="max-width:460px;width:100%;">
        <div class="ujmk-rico mx-auto">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M12 7v5l3 2"></path>
            </svg>
        </div>
        <h1 class="h3 fw-bold">419 — Sesi Telah Berakhir</h1>
        <p class="ujmk-sub">Sesi halaman Anda sudah kedaluwarsa demi keamanan akun. Silakan muat ulang halaman atau masuk kembali untuk melanjutkan.</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            @auth
                <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="ujmk-btn ujmk-btn-primary">Kembali ke Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="ujmk-btn ujmk-btn-primary">Masuk Kembali</a>
            @endauth
            <a href="{{ route('home') }}" class="ujmk-btn">Halaman Utama</a>
        </div>
    </div>
</div>
@endsection
