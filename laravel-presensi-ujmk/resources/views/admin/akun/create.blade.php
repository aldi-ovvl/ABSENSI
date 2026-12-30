@extends('layouts.app')

@section('title', 'Tambah Akun Pengguna')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Tambah Akun Pengguna</h1>
            <p class="ujmk-sub">Buat akun baru dengan kewajiban mengganti kata sandi saat login pertama.</p>
        </div>
    </div>
    <a href="{{ route('admin.akun.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.akun.store') }}" class="d-flex flex-column gap-3">
        @csrf
        @include('admin.akun._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Buat Akun</button>
            <a href="{{ route('admin.akun.index') }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
