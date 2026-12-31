@extends('layouts.app')

@section('title', 'Detail Pengajuan Izin / Sakit')

@section('content')
@php
    $kmk = $pengajuanIzin->kelasMataKuliah ?? $pengajuanIzin->sesi?->jadwal?->kelasMataKuliah;
    $pillClass = match ($pengajuanIzin->status) {
        'disetujui' => 'aktif',
        'ditolak' => 'nonaktif',
        default => 'cuti',
    };
@endphp

<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Detail Pengajuan {{ $pengajuanIzin->jenis_label }}</h1>
            <p class="ujmk-sub">{{ $kmk?->mataKuliah?->nama ?: '-' }} · {{ $kmk?->kelas?->nama ?: '-' }}</p>
        </div>
    </div>
    <div class="ujmk-actions">
        @if ($pengajuanIzin->isDitolak() && $pengajuanIzin->sesi_presensi_id)
            <a href="{{ route('mahasiswa.izin.create', ['kelas_mata_kuliah_id' => $kmk?->id, 'sesi_presensi_id' => $pengajuanIzin->sesi_presensi_id]) }}" class="ujmk-btn ujmk-btn-primary">Ajukan Ulang</a>
        @endif
        <a href="{{ route('mahasiswa.izin.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>Mata Kuliah</small><strong>{{ $kmk?->mataKuliah?->nama ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Kelas</small><strong>{{ $kmk?->kelas?->nama ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Dosen Pengampu</small><strong>{{ $kmk?->dosen?->nama_gelar ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Tanggal Sesi</small><strong>{{ $pengajuanIzin->sesi?->tanggal?->format('d/m/Y') ?? $pengajuanIzin->tanggal_mulai?->format('d/m/Y') ?? '-' }}@if ($pengajuanIzin->sesi) · Pertemuan {{ $pengajuanIzin->sesi->pertemuan_ke }}@endif</strong></div>
        <div class="ujmk-detail-item"><small>Jenis Pengajuan</small><span class="ujmk-st {{ $pengajuanIzin->target_status }}">{{ $pengajuanIzin->jenis_label }}</span></div>
        <div class="ujmk-detail-item"><small>Status Pengajuan</small><span class="ujmk-status-pill {{ $pillClass }}">{{ $pengajuanIzin->status_label }}</span></div>
        <div class="ujmk-detail-item"><small>Tanggal Pengajuan</small><strong>{{ $pengajuanIzin->created_at?->format('d/m/Y H:i') ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Tanggal Keputusan</small><strong>{{ $pengajuanIzin->ditinjau_pada?->format('d/m/Y H:i') ?: '-' }}</strong></div>
    </div>

    <hr class="my-1" style="border-color:var(--ujmk-border);">

    <div>
        <small class="ujmk-sub fw-semibold d-block mb-1">Alasan Pengajuan</small>
        <p class="mb-0" style="white-space:pre-line;">{{ $pengajuanIzin->alasan }}</p>
    </div>

    <div>
        <small class="ujmk-sub fw-semibold d-block mb-1">Catatan Dosen</small>
        <p class="mb-0" style="white-space:pre-line;">{{ $pengajuanIzin->catatan_peninjau ?: 'Belum ada catatan dari dosen.' }}</p>
    </div>

    <div>
        <small class="ujmk-sub fw-semibold d-block mb-1">Bukti Pendukung</small>
        @if ($pengajuanIzin->hasEvidence())
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('mahasiswa.izin.bukti', $pengajuanIzin) }}" target="_blank" rel="noopener" class="ujmk-btn ujmk-btn-sm">Buka Bukti Pendukung</a>
                <small class="ujmk-sub">{{ $pengajuanIzin->bukti_nama_asli }} ({{ $pengajuanIzin->bukti_ukuran_kb }} KB)</small>
            </div>
        @else
            <span class="text-muted small">Tidak ada file bukti pendukung.</span>
        @endif
    </div>
</div>
@endsection
