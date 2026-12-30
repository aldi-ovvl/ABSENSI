@extends('layouts.app')

@section('title', 'Edit Dosen')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Edit Dosen</h1>
            <p class="ujmk-sub">Perbarui data {{ $dosen->nama_gelar }}.</p>
        </div>
    </div>
    <a href="{{ route('admin.dosen.show', $dosen) }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.dosen.update', $dosen) }}" class="d-flex flex-column gap-3">
        @csrf
        @method('PUT')
        @include('admin.dosen._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.dosen.show', $dosen) }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
