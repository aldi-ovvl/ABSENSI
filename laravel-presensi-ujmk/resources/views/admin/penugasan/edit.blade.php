@extends('layouts.app')

@section('title', 'Edit Penugasan Dosen')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Edit Penugasan Dosen</h1>
            <p class="ujmk-sub">Perbarui penugasan {{ $penugasan->mataKuliah?->nama }} — {{ $penugasan->kelas?->nama }}.</p>
        </div>
    </div>
    <a href="{{ route('admin.penugasan.show', $penugasan) }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.penugasan.update', $penugasan) }}" class="d-flex flex-column gap-3">
        @csrf
        @method('PUT')
        @include('admin.penugasan._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.penugasan.show', $penugasan) }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
