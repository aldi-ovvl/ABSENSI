@extends('layouts.app')

@section('title', 'Edit Mata Kuliah')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Edit Mata Kuliah</h1>
            <p class="ujmk-sub">Perbarui data {{ $mataKuliah->nama }} ({{ $mataKuliah->kode }}).</p>
        </div>
    </div>
    <a href="{{ route('admin.mata-kuliah.show', $mataKuliah) }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.mata-kuliah.update', $mataKuliah) }}" class="d-flex flex-column gap-3">
        @csrf
        @method('PUT')
        @include('admin.mata-kuliah._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.mata-kuliah.show', $mataKuliah) }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
