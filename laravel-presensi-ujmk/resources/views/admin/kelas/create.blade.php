@extends('layouts.app')

@section('title', 'Tambah Kelas')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Tambah Kelas</h1>
            <p class="ujmk-sub">Buat kelas baru yang terhubung ke program studi.</p>
        </div>
    </div>
    <a href="{{ route('admin.kelas.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.kelas.store') }}" class="d-flex flex-column gap-3">
        @csrf
        @include('admin.kelas._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Kelas</button>
            <a href="{{ route('admin.kelas.index') }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
