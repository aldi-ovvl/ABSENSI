@extends('layouts.app')

@section('title', 'Tinjau Pengajuan Izin / Sakit')

@section('content')
@php
    $kmk = $pengajuanIzin->kelasMataKuliah ?? $pengajuanIzin->sesi?->jadwal?->kelasMataKuliah;
    $pillClass = match ($pengajuanIzin->status) {
        'disetujui' => 'aktif',
        'ditolak' => 'nonaktif',
        default => 'cuti',
    };
    $sudahHadir = $presensiSaatIni && $presensiSaatIni->status === 'H';
@endphp

<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Tinjau Pengajuan {{ $pengajuanIzin->jenis_label }}</h1>
            <p class="ujmk-sub">{{ $pengajuanIzin->mahasiswa?->nama_lengkap }} (NIM {{ $pengajuanIzin->mahasiswa?->nim }}) · {{ $kmk?->mataKuliah?->nama }}</p>
        </div>
    </div>
    <a href="{{ route('dosen.izin.index') }}" class="ujmk-btn">← Kembali</a>
</div>

@if ($sudahHadir && $pengajuanIzin->isMenunggu())
    <div class="ujmk-alert" role="alert">
        Perhatian: Mahasiswa ini sudah memiliki status presensi <strong>Hadir (H)</strong> pada sesi ini. Status Hadir tidak boleh ditimpa menjadi Izin atau Sakit sehingga pengajuan tidak dapat disetujui.
    </div>
@endif

<div class="row g-4 align-items-start">
    <div class="col-12 col-xl-7">
        <div class="ujmk-card">
            <h2>Informasi Pengajuan</h2>
            <div class="ujmk-detail-grid">
                <div class="ujmk-detail-item"><small>Nama Mahasiswa</small><strong>{{ $pengajuanIzin->mahasiswa?->nama_lengkap ?: '-' }}</strong></div>
                <div class="ujmk-detail-item"><small>NIM</small><strong>{{ $pengajuanIzin->mahasiswa?->nim ?: '-' }}</strong></div>
                <div class="ujmk-detail-item"><small>Mata Kuliah</small><strong>{{ $kmk?->mataKuliah?->nama ?: '-' }}</strong></div>
                <div class="ujmk-detail-item"><small>Kelas</small><strong>{{ $kmk?->kelas?->nama ?: '-' }}</strong></div>
                <div class="ujmk-detail-item"><small>Tanggal Sesi</small><strong>{{ $pengajuanIzin->sesi?->tanggal?->format('d/m/Y') ?? $pengajuanIzin->tanggal_mulai?->format('d/m/Y') ?? '-' }}@if ($pengajuanIzin->sesi) · Pertemuan {{ $pengajuanIzin->sesi->pertemuan_ke }}@endif</strong></div>
                <div class="ujmk-detail-item"><small>Status Sesi</small><strong>{{ $pengajuanIzin->sesi ? ucfirst($pengajuanIzin->sesi->status) : '-' }}</strong></div>
                <div class="ujmk-detail-item"><small>Jenis Pengajuan</small><span class="ujmk-st {{ $pengajuanIzin->target_status }}">{{ $pengajuanIzin->jenis_label }}</span></div>
                <div class="ujmk-detail-item"><small>Status Pengajuan</small><span class="ujmk-status-pill {{ $pillClass }}">{{ $pengajuanIzin->status_label }}</span></div>
                <div class="ujmk-detail-item">
                    <small>Status Presensi Saat Ini</small>
                    @if ($presensiSaatIni)
                        <span class="ujmk-st {{ $presensiSaatIni->status }}">{{ $presensiSaatIni->status_label }} ({{ $presensiSaatIni->status }})</span>
                    @else
                        <strong>Belum tercatat</strong>
                    @endif
                </div>
                <div class="ujmk-detail-item"><small>Tanggal Pengajuan</small><strong>{{ $pengajuanIzin->created_at?->format('d/m/Y H:i') ?: '-' }}</strong></div>
            </div>

            <hr class="my-1" style="border-color:var(--ujmk-border);">

            <div>
                <small class="ujmk-sub fw-semibold d-block mb-1">Alasan Pengajuan</small>
                <p class="mb-0" style="white-space:pre-line;">{{ $pengajuanIzin->alasan }}</p>
            </div>

            <div>
                <small class="ujmk-sub fw-semibold d-block mb-1">Bukti Pendukung</small>
                @if ($pengajuanIzin->hasEvidence())
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ route('dosen.izin.bukti', $pengajuanIzin) }}" target="_blank" rel="noopener" class="ujmk-btn ujmk-btn-sm">Buka Bukti Pendukung</a>
                        <small class="ujmk-sub">{{ $pengajuanIzin->bukti_nama_asli }} ({{ $pengajuanIzin->bukti_ukuran_kb }} KB)</small>
                    </div>
                @else
                    <span class="text-muted small">Tidak ada bukti pendukung terlampir.</span>
                @endif
            </div>
        </div>

        @if ($pengajuanIzin->koreksiLogs->isNotEmpty())
            <div class="ujmk-card mt-4">
                <h2>Riwayat Audit Presensi</h2>
                <div class="table-responsive">
                    <table class="table ujmk-table mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Perubahan</th>
                                <th>Oleh</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pengajuanIzin->koreksiLogs as $log)
                                <tr>
                                    <td class="text-nowrap">{{ $log->dikoreksi_pada?->format('d/m/Y H:i') }}</td>
                                    <td class="text-nowrap">{{ $log->status_sebelum ?: '—' }} → <strong>{{ $log->status_sesudah }}</strong></td>
                                    <td>{{ $log->pengoreksi?->name ?: '-' }}</td>
                                    <td>{{ $log->alasan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <div class="col-12 col-xl-5">
        @if ($pengajuanIzin->isMenunggu())
            <div class="ujmk-card mb-4">
                <h2>Setujui Pengajuan</h2>
                <p class="small ujmk-sub mb-0">
                    Menyetujui pengajuan ini akan menetapkan status presensi menjadi <strong>{{ $pengajuanIzin->target_status }} ({{ $pengajuanIzin->jenis_label }})</strong> dan mencatat log audit. Status Hadir (H) tidak akan ditimpa.
                </p>
                <form method="POST" action="{{ route('dosen.izin.approve', $pengajuanIzin) }}" class="d-flex flex-column gap-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="catatan_setujui" class="ujmk-lbl">Catatan Persetujuan (Opsional)</label>
                        <textarea id="catatan_setujui" name="catatan_peninjau" class="ujmk-textarea" maxlength="1000" placeholder="Tambahkan catatan jika diperlukan.">{{ old('catatan_peninjau') }}</textarea>
                    </div>
                    <button type="submit" class="ujmk-btn ujmk-btn-ok" @disabled($sudahHadir)>
                        Setujui ({{ $pengajuanIzin->jenis_label }} → {{ $pengajuanIzin->target_status }})
                    </button>
                </form>
            </div>

            <div class="ujmk-card">
                <h2>Tolak Pengajuan</h2>
                <p class="small ujmk-sub mb-0">
                    Menolak pengajuan tidak mengubah status presensi menjadi Izin/Sakit. Mahasiswa dapat mengajukan ulang setelah ditolak.
                </p>
                <form method="POST" action="{{ route('dosen.izin.reject', $pengajuanIzin) }}" class="d-flex flex-column gap-3" novalidate>
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="catatan_tolak" class="ujmk-lbl">Catatan Penolakan <span class="text-danger">*</span></label>
                        <textarea id="catatan_tolak" name="catatan_peninjau" class="ujmk-textarea @error('catatan_peninjau') is-invalid @enderror" maxlength="1000" placeholder="Jelaskan alasan penolakan pengajuan." required>{{ old('catatan_peninjau') }}</textarea>
                        @error('catatan_peninjau')<div class="ujmk-err">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="ujmk-btn ujmk-btn-danger">Tolak Pengajuan</button>
                </form>
            </div>
        @else
            <div class="ujmk-card">
                <h2>Keputusan Sudah Ditetapkan</h2>
                <div class="ujmk-detail-grid">
                    <div class="ujmk-detail-item"><small>Status</small><span class="ujmk-status-pill {{ $pillClass }}">{{ $pengajuanIzin->status_label }}</span></div>
                    <div class="ujmk-detail-item"><small>Diputuskan Oleh</small><strong>{{ $pengajuanIzin->peninjau?->name ?: '-' }}</strong></div>
                    <div class="ujmk-detail-item"><small>Waktu Keputusan</small><strong>{{ $pengajuanIzin->ditinjau_pada?->format('d/m/Y H:i') ?: '-' }}</strong></div>
                </div>
                <div>
                    <small class="ujmk-sub fw-semibold d-block mb-1">Catatan Keputusan</small>
                    <p class="mb-0" style="white-space:pre-line;">{{ $pengajuanIzin->catatan_peninjau ?: '-' }}</p>
                </div>
                <p class="small ujmk-sub mb-0">Pengajuan yang sudah diputuskan tidak dapat diputuskan kembali secara langsung.</p>
            </div>
        @endif
    </div>
</div>
@endsection
