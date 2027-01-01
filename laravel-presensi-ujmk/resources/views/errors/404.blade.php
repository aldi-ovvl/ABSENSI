@extends('layouts.guest')

@section('title', 'Halaman Tidak Ditemukan')

@section('content')
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4 px-3">
    <div class="ujmk-card text-center" style="max-width:460px;width:100%;">
        <div class="ujmk-rico mx-auto">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="M21 21l-4.35-4.35M9 9l4 4M13 9l-4 4"></path>
            </svg>
        </div>
        <h1 class="h3 fw-bold">404 — Halaman Tidak Ditemukan</h1>
        <p class="ujmk-sub">Maaf, halaman yang Anda cari tidak tersedia atau mungkin telah dipindahkan.</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            @auth
                <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="ujmk-btn ujmk-btn-primary">Kembali ke Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="ujmk-btn ujmk-btn-primary">Ke Halaman Masuk</a>
            @endauth
            <button type="button" class="ujmk-btn" onclick="window.history.length > 1 ? window.history.back() : (window.location.href = '{{ route('home') }}')">Kembali</button>
        </div>
    </div>
</div>
@endsection
