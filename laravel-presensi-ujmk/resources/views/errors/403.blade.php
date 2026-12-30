@extends('layouts.guest')

@section('title', 'Akses Ditolak')

@section('content')
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="ujmk-card text-center" style="max-width:460px;width:100%;">
        <div class="ujmk-rico mx-auto">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6zM9 9l6 6M15 9l-6 6"></path>
            </svg>
        </div>
        <h1 class="h3 fw-bold">403 — Akses Ditolak</h1>
        <p class="ujmk-sub">{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}</p>
        <div class="d-flex justify-content-center gap-2">
            @auth
                <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="ujmk-btn ujmk-btn-primary">Kembali ke Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="ujmk-btn ujmk-btn-primary">Ke Halaman Masuk</a>
            @endauth
        </div>
    </div>
</div>
@endsection
