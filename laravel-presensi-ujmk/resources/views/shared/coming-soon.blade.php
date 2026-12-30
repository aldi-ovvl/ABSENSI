@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="ujmk-rhead">
    <div class="ujmk-rico">
        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 21a9 9 0 100-18 9 9 0 000 18zM12 8v4M12 16h.01"></path>
        </svg>
    </div>
    <div>
        <h1>{{ $title }}</h1>
        <p class="ujmk-sub">Area {{ $roleLabel }} · Tahap 1 (Fondasi Sistem)</p>
    </div>
</div>

<div class="ujmk-card">
    <span class="ujmk-badge">Tahap Berikutnya</span>
    <h2>Modul disiapkan dalam fondasi database</h2>
    <p class="ujmk-sub">{{ $subtitle }}</p>
    <div>
        <a href="{{ route($backRoute) }}" class="ujmk-btn ujmk-btn-primary">Kembali ke Dashboard</a>
    </div>
</div>
@endsection
