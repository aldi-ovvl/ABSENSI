@extends('layouts.app')

@section('title', 'Edit Program Studi')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Edit Program Studi</h1>
            <p class="ujmk-sub">Perbarui data {{ $programStudi->nama }} ({{ $programStudi->kode }}).</p>
        </div>
    </div>
    <a href="{{ route('admin.program-studi.show', $programStudi) }}" class="ujmk-btn">← Kembali</a>
</div>

@include('admin.partials.errors')

<div class="ujmk-card">
    <form method="POST" action="{{ route('admin.program-studi.update', $programStudi) }}" class="d-flex flex-column gap-3">
        @csrf
        @method('PUT')
        @include('admin.program-studi._form')
        <div class="d-flex flex-wrap gap-2 pt-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Perubahan</button>
            <a href="{{ route('admin.program-studi.show', $programStudi) }}" class="ujmk-btn">Batal</a>
        </div>
    </form>
</div>
@endsection
