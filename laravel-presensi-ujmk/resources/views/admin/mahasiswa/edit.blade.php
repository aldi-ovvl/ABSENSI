@extends('layouts.app')

@section('title', 'Edit Mahasiswa')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Edit Mahasiswa</h1>
            <p class="ujmk-sub">Perbarui data {{ $mahasiswa->nama_lengkap }} ({{ $mahasiswa->nim }}).</p>
        </div>
    </div>
    <a href="{{ route('admin.mahasiswa.show', $mahasiswa) }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.mahasiswa.update', $mahasiswa) }}" class="d-flex flex-column gap-3">
        @csrf
        @method('PUT')
        @include('admin.mahasiswa._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.mahasiswa.show', $mahasiswa) }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
