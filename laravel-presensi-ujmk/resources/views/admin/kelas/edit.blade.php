@extends('layouts.app')

@section('title', 'Edit Kelas')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Edit Kelas</h1>
            <p class="ujmk-sub">Perbarui data kelas {{ $kelas->nama }} ({{ $kelas->kode }}).</p>
        </div>
    </div>
    <a href="{{ route('admin.kelas.show', $kelas) }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.kelas.update', $kelas) }}" class="d-flex flex-column gap-3">
        @csrf
        @method('PUT')
        @include('admin.kelas._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.kelas.show', $kelas) }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
