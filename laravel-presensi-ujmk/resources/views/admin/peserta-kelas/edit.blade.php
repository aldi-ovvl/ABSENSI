@extends('layouts.app')

@section('title', 'Edit Peserta Kelas')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Edit Peserta Kelas</h1>
            <p class="ujmk-sub">Perbarui status kepesertaan tanpa menghapus riwayat akademik sebelumnya.</p>
        </div>
    </div>
    <a href="{{ route('admin.peserta-kelas.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.peserta-kelas.update', $peserta) }}" class="d-flex flex-column gap-3">
        @csrf
        @method('PUT')
        @include('admin.peserta-kelas._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.peserta-kelas.index') }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
