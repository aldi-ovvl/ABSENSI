@extends('layouts.app')

@section('title', 'Tambah Dosen')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Tambah Dosen</h1>
            <p class="ujmk-sub">Daftarkan data dosen pengampu baru ke dalam sistem.</p>
        </div>
    </div>
    <a href="{{ route('admin.dosen.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.dosen.store') }}" class="d-flex flex-column gap-3">
        @csrf
        @include('admin.dosen._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Dosen</button>
            <a href="{{ route('admin.dosen.index') }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
