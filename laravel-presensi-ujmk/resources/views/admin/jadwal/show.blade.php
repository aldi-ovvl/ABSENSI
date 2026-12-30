@extends('layouts.app')

@section('title', 'Detail Jadwal Perkuliahan')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>{{ $jadwal->kelasMataKuliah?->mataKuliah?->nama }}</h1>
            <p class="ujmk-sub">{{ $jadwal->hari }}, {{ substr($jadwal->jam_mulai, 0, 5) }}–{{ substr($jadwal->jam_selesai, 0, 5) }} · {{ $jadwal->kelasMataKuliah?->kelas?->nama }}</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.jadwal.edit', $jadwal) }}" class="ujmk-btn ujmk-btn-primary">Edit</a>
        <form method="POST" action="{{ route('admin.jadwal.toggle-status', $jadwal) }}" onsubmit="return confirm('Ubah status aktif jadwal ini?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="ujmk-btn {{ $jadwal->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                {{ $jadwal->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
        </form>
        <a href="{{ route('admin.jadwal.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-card">
    @if ($terkunci ?? false)
        <div class="ujmk-alert" role="alert">
            Jadwal ini sudah memiliki sesi presensi sehingga <strong>Penugasan Kelas &amp; Mata Kuliah</strong> dikunci. Buat jadwal baru jika ingin menggunakan penugasan berbeda.
        </div>
    @endif
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>Mata Kuliah</small><strong>{{ $jadwal->kelasMataKuliah?->mataKuliah?->kode }} — {{ $jadwal->kelasMataKuliah?->mataKuliah?->nama }}</strong></div>
        <div class="ujmk-detail-item"><small>Kelas</small><strong>{{ $jadwal->kelasMataKuliah?->kelas?->nama }} ({{ $jadwal->kelasMataKuliah?->kelas?->programStudi?->kode }})</strong></div>
        <div class="ujmk-detail-item"><small>Dosen Pengampu</small><strong>{{ $jadwal->kelasMataKuliah?->dosen?->nama_gelar }}</strong></div>
        <div class="ujmk-detail-item"><small>Periode Akademik</small><strong>{{ $jadwal->kelasMataKuliah?->tahun_ajaran }} · {{ ucfirst((string) $jadwal->kelasMataKuliah?->semester) }}</strong></div>
        <div class="ujmk-detail-item"><small>Hari &amp; Jam</small><strong>{{ $jadwal->hari }}, {{ substr($jadwal->jam_mulai, 0, 5) }}–{{ substr($jadwal->jam_selesai, 0, 5) }}</strong></div>
        <div class="ujmk-detail-item"><small>Ruangan / Gedung</small><strong>{{ $jadwal->ruangan ?: '-' }} {{ $jadwal->gedung ? "· {$jadwal->gedung}" : '' }}</strong></div>
        <div class="ujmk-detail-item">
            <small>Status</small>
            <span class="ujmk-status-pill {{ $jadwal->is_active ? 'aktif' : 'nonaktif' }}">{{ $jadwal->is_active ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        <div class="ujmk-detail-item"><small>Riwayat Sesi Presensi</small><strong>{{ $totalSesi }} sesi</strong></div>
    </div>
</div>

@if (! ($terkunci ?? false) && $totalSesi === 0)
    <div class="ujmk-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-1 text-danger">Hapus Jadwal</h2>
                <p class="small text-muted">Jadwal ini belum memiliki riwayat sesi presensi.</p>
            </div>
            <form method="POST" action="{{ route('admin.jadwal.destroy', $jadwal) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ujmk-btn ujmk-btn-danger">Hapus</button>
            </form>
        </div>
    </div>
@endif
@endsection
