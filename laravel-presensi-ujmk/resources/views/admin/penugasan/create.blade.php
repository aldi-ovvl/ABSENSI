@extends('layouts.app')

@section('title', 'Tambah Penugasan Dosen')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Tambah Penugasan Dosen</h1>
            <p class="ujmk-sub">Hubungkan dosen pengampu dengan kelas dan mata kuliah pada periode tertentu.</p>
        </div>
    </div>
    <a href="{{ route('admin.penugasan.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.penugasan.store') }}" class="d-flex flex-column gap-3">
        @csrf
        @include('admin.penugasan._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Penugasan</button>
            <a href="{{ route('admin.penugasan.index') }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
