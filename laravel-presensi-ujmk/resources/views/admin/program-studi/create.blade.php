@extends('layouts.app')

@section('title', 'Tambah Program Studi')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Tambah Program Studi</h1>
            <p class="ujmk-sub">Tambahkan program studi baru ke sistem akademik.</p>
        </div>
    </div>
    <a href="{{ route('admin.program-studi.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.program-studi.store') }}" class="d-flex flex-column gap-3">
        @csrf
        @include('admin.program-studi._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Program Studi</button>
            <a href="{{ route('admin.program-studi.index') }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
