@extends('layouts.app')

@section('title', 'Detail Sesi Presensi')

@section('content')
@php $isOpen = $sesi->isOpen(); @endphp

<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>{{ $sesi->jadwal?->kelasMataKuliah?->mataKuliah?->nama }}</h1>
            <p class="ujmk-sub">
                {{ $sesi->jadwal?->kelasMataKuliah?->kelas?->nama }} · Pertemuan {{ $sesi->pertemuan_ke }} · {{ $sesi->tanggal?->format('d/m/Y') }}
            </p>
        </div>
    </div>
    <div class="ujmk-actions">
        @if ($isOpen)
            <form method="POST" action="{{ route('dosen.sesi.close', $sesi) }}" onsubmit="return confirm('Tutup sesi presensi ini sekarang? Peserta wajib yang belum presensi akan dicatat Alfa.')">
                @csrf
                @method('PATCH')
                <button type="submit" class="ujmk-btn ujmk-btn-danger">Tutup Sesi</button>
            </form>
        @endif
        <a href="{{ route('dosen.sesi.kehadiran', $sesi) }}" class="ujmk-btn">Daftar Kehadiran</a>
        <a href="{{ route('dosen.sesi.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

@include('admin.partials.errors')

@if ($isOpen)
    <div class="ujmk-banner dosen">
        <div>
            <p class="small opacity-75">● Sesi aktif · Kode Presensi (hanya berlaku selama sesi dibuka)</p>
            <p class="ujmk-kpi-big my-1">{{ $kodeAktif ?? '—' }}</p>
            <p class="small mb-0">
                Dibuka {{ $sesi->waktu_buka?->format('d/m/Y H:i') }} · Berakhir {{ $sesi->waktu_tutup?->format('d/m/Y H:i') }} ({{ config('app.timezone') }})
            </p>
        </div>
        <form method="POST" action="{{ route('dosen.sesi.extend', $sesi) }}" class="d-flex flex-wrap align-items-end gap-2 bg-white text-dark p-3 rounded-4">
            @csrf
            @method('PATCH')
            <div>
                <label for="tambah_menit" class="form-label small fw-bold mb-1">Perpanjang (menit)</label>
                <input id="tambah_menit" type="number" name="tambah_menit" value="15" min="1" max="180" class="form-control form-control-sm" style="width:96px;" required>
            </div>
            <div>
                <label for="catatan_perpanjang" class="form-label small fw-bold mb-1">Catatan (opsional)</label>
                <input id="catatan_perpanjang" type="text" name="catatan" maxlength="255" class="form-control form-control-sm" placeholder="Alasan perpanjangan">
            </div>
            <button type="submit" class="ujmk-btn ujmk-btn-sm ujmk-btn-primary">Perpanjang</button>
        </form>
    </div>
@else
    <div class="ujmk-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <span class="ujmk-status-pill {{ $sesi->status === 'ditutup' ? 'lulus' : 'nonaktif' }}">Status: {{ ucfirst($sesi->status) }}</span>
                <p class="small ujmk-sub mt-2 mb-0">
                    Kode sesi tidak lagi berlaku dan tidak ditampilkan setelah sesi ditutup.
                    @if ($sesi->ditutup_otomatis)
                        Sesi ini ditutup otomatis oleh sistem karena melewati waktu berakhir.
                    @endif
                </p>
            </div>
        </div>
    </div>
@endif

<div class="row g-3">
    @foreach ([
        ['label' => 'Hadir (H)', 'n' => $ringkasan['H']],
        ['label' => 'Izin (I)', 'n' => $ringkasan['I']],
        ['label' => 'Sakit (S)', 'n' => $ringkasan['S']],
        ['label' => 'Alfa (A)', 'n' => $ringkasan['A']],
    ] as $kpi)
        <div class="col-6 col-md-3">
            <div class="ujmk-card ujmk-stat h-100">
                <p class="ujmk-sub small">{{ $kpi['label'] }}</p>
                <p class="ujmk-num">{{ $kpi['n'] }}</p>
            </div>
        </div>
    @endforeach
</div>

<div class="ujmk-card">
    <h2>Informasi Waktu Asli Sesi</h2>
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>Tanggal Sesi</small><strong>{{ $sesi->tanggal?->format('d/m/Y') }}</strong></div>
        <div class="ujmk-detail-item"><small>Waktu Mulai</small><strong>{{ $sesi->waktu_buka?->format('d/m/Y H:i:s') }}</strong></div>
        <div class="ujmk-detail-item"><small>Waktu Berakhir Terjadwal</small><strong>{{ $sesi->waktu_tutup?->format('d/m/Y H:i:s') }}</strong></div>
        <div class="ujmk-detail-item"><small>Waktu Penutupan Aktual</small><strong>{{ $sesi->waktu_ditutup_aktual?->format('d/m/Y H:i:s') ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Materi</small><strong>{{ $sesi->materi ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Zona Waktu</small><strong>{{ config('app.timezone') }}</strong></div>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-toolbar">
        <h2>Daftar Kehadiran Peserta ({{ $ringkasan['total_peserta'] }})</h2>
        <span class="small ujmk-sub">Koreksi status tidak mengubah tanggal atau jam asli sesi dan selalu tercatat dalam audit log.</span>
    </div>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th>Status Saat Ini</th>
                    <th>Metode / Waktu</th>
                    <th>Koreksi Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesertaRows as $row)
                    @php
                        $mhs = $row['mahasiswa'];
                        $rec = $row['presensi'];
                    @endphp
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $mhs?->nim }}</td>
                        <td>
                            <strong>{{ $mhs?->nama_lengkap }}</strong>
                            @if ($rec?->catatan)
                                <br><small class="ujmk-sub">{{ $rec->catatan }}</small>
                            @endif
                        </td>
                        <td>
                            @if ($rec)
                                <span class="ujmk-st {{ $rec->status }}">{{ $rec->status }} · {{ $rec->status_label }}</span>
                            @else
                                <span class="ujmk-status-pill mengulang">Belum Presensi</span>
                            @endif
                        </td>
                        <td class="small text-nowrap">
                            @if ($rec)
                                {{ ucfirst($rec->metode) }}<br>
                                <span class="ujmk-sub">{{ $rec->waktu_presensi?->format('H:i:s') ?: ($rec->dikoreksi_pada?->format('d/m H:i') ?? '-') }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if ($mhs)
                                <form method="POST" action="{{ route('dosen.sesi.koreksi', $sesi) }}" class="d-flex flex-wrap gap-1 align-items-center">
                                    @csrf
                                    <input type="hidden" name="mahasiswa_id" value="{{ $mhs->id }}">
                                    <select name="status" class="form-select form-select-sm" style="width:92px;" required>
                                        @foreach (['H' => 'Hadir', 'I' => 'Izin', 'S' => 'Sakit', 'A' => 'Alfa'] as $kode => $label)
                                            <option value="{{ $kode }}" @selected(($rec?->status ?? 'A') === $kode)>{{ $kode }} - {{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="alasan" class="form-control form-control-sm" style="min-width:150px;max-width:210px;" maxlength="500" placeholder="Alasan koreksi..." required>
                                    <button type="submit" class="ujmk-btn ujmk-btn-sm ujmk-btn-primary">Simpan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Tidak ada peserta wajib pada sesi ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-6">
        <div class="ujmk-card h-100">
            <h2>Riwayat Perpanjangan Sesi</h2>
            <div class="table-responsive">
                <table class="table ujmk-table mb-0">
                    <thead><tr><th>Waktu Sebelum</th><th>Waktu Sesudah</th><th>Tambah</th><th>Oleh</th></tr></thead>
                    <tbody>
                        @forelse ($sesi->perpanjanganLogs as $log)
                            <tr>
                                <td class="text-nowrap">{{ $log->waktu_tutup_sebelum?->format('d/m/Y H:i') }}</td>
                                <td class="text-nowrap">{{ $log->waktu_tutup_sesudah?->format('d/m/Y H:i') }}</td>
                                <td>+{{ $log->tambah_menit }} mnt</td>
                                <td class="small">{{ $log->pengubah?->name }}<br><span class="ujmk-sub">{{ $log->diperpanjang_pada?->format('d/m H:i') }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Belum ada perpanjangan waktu sesi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="ujmk-card h-100">
            <h2>Log Audit Koreksi Status</h2>
            <div class="table-responsive">
                <table class="table ujmk-table mb-0">
                    <thead><tr><th>Mahasiswa</th><th>Perubahan</th><th>Alasan</th><th>Pengoreksi</th></tr></thead>
                    <tbody>
                        @forelse ($sesi->koreksiLogs->sortByDesc('dikoreksi_pada') as $klog)
                            <tr>
                                <td class="small"><strong>{{ $klog->mahasiswa?->nama_lengkap }}</strong><br><span class="ujmk-sub">{{ $klog->mahasiswa?->nim }}</span></td>
                                <td class="text-nowrap small">
                                    <span class="ujmk-st {{ $klog->status_sebelum ?? 'A' }}">{{ $klog->status_sebelum ?? '—' }}</span>
                                    →
                                    <span class="ujmk-st {{ $klog->status_sesudah }}">{{ $klog->status_sesudah }}</span>
                                </td>
                                <td class="small">{{ $klog->alasan }}</td>
                                <td class="small text-nowrap">{{ $klog->pengoreksi?->name }}<br><span class="ujmk-sub">{{ $klog->dikoreksi_pada?->format('d/m/Y H:i') }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Belum ada riwayat koreksi status presensi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
