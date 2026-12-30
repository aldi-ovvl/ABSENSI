@extends('layouts.app')

@section('title', 'Tambah Mata Kuliah')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Tambah Mata Kuliah</h1>
            <p class="ujmk-sub">Tambahkan mata kuliah baru ke katalog program studi.</p>
        </div>
    </div>
    <a href="{{ route('admin.mata-kuliah.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.mata-kuliah.store') }}" class="d-flex flex-column gap-3">
        @csrf
        @include('admin.mata-kuliah._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Mata Kuliah</button>
            <a href="{{ route('admin.mata-kuliah.index') }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
