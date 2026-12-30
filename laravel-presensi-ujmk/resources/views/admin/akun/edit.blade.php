@extends('layouts.app')

@section('title', 'Edit Akun Pengguna')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Edit Akun Pengguna</h1>
            <p class="ujmk-sub">Perbarui informasi akun {{ $akun->username }}.</p>
        </div>
    </div>
    <a href="{{ route('admin.akun.show', $akun) }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.akun.update', $akun) }}" class="d-flex flex-column gap-3">
        @csrf
        @method('PUT')
        @include('admin.akun._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.akun.show', $akun) }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
