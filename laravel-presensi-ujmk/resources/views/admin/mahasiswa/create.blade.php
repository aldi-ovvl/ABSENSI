@extends('layouts.app')

@section('title', 'Tambah Mahasiswa')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Tambah Mahasiswa</h1>
            <p class="ujmk-sub">Daftarkan data mahasiswa baru beserta relasi program studi dan kelas.</p>
        </div>
    </div>
    <a href="{{ route('admin.mahasiswa.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.mahasiswa.store') }}" class="d-flex flex-column gap-3">
        @csrf
        @include('admin.mahasiswa._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Mahasiswa</button>
            <a href="{{ route('admin.mahasiswa.index') }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
