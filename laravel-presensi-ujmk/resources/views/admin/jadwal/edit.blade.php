@extends('layouts.app')

@section('title', 'Edit Jadwal Perkuliahan')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Edit Jadwal Perkuliahan</h1>
            <p class="ujmk-sub">Perbarui jadwal {{ $jadwal->kelasMataKuliah?->mataKuliah?->nama }} ({{ $jadwal->hari }}).</p>
        </div>
    </div>
    <a href="{{ route('admin.jadwal.show', $jadwal) }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.jadwal.update', $jadwal) }}" class="d-flex flex-column gap-3">
        @csrf
        @method('PUT')
        @include('admin.jadwal._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.jadwal.show', $jadwal) }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
