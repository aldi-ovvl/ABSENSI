@extends('layouts.app')

@section('title', 'Tambah Jadwal Perkuliahan')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Tambah Jadwal Perkuliahan</h1>
            <p class="ujmk-sub">Atur hari, jam, dan ruangan dengan pemeriksaan bentrok otomatis di server.</p>
        </div>
    </div>
    <a href="{{ route('admin.jadwal.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.jadwal.store') }}" class="d-flex flex-column gap-3">
        @csrf
        @include('admin.jadwal._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Jadwal</button>
            <a href="{{ route('admin.jadwal.index') }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
