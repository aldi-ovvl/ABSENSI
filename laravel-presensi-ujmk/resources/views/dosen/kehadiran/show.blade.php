@extends('layouts.app')

@section('title', 'Daftar Kehadiran Sesi')

@section('content')
@php $kmk = $sesi->jadwal?->kelasMataKuliah; @endphp

<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Daftar Kehadiran — {{ $kmk?->mataKuliah?->nama ?: '-' }}</h1>
            <p class="ujmk-sub">
                {{ $kmk?->kelas?->nama ?: '-' }} · Pertemuan {{ $sesi->pertemuan_ke }} · {{ $sesi->tanggal?->format('d/m/Y') ?: '-' }}
            </p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('dosen.sesi.show', $sesi) }}" class="ujmk-btn">Kelola / Koreksi Sesi</a>
        <a href="{{ route('dosen.kehadiran.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item">
            <small>Mata Kuliah</small>
            <strong>{{ $kmk?->mataKuliah?->nama ?: '-' }}</strong>
            @if ($kmk && ! $kmk->is_active)
                <span class="ujmk-status-pill nonaktif ms-1">Penugasan nonaktif</span>
            @endif
        </div>
        <div class="ujmk-detail-item"><small>Kelas</small><strong>{{ $kmk?->kelas?->nama ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Tanggal Sesi</small><strong>{{ $sesi->tanggal?->format('d/m/Y') ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Jam Mulai Sesi</small><strong>{{ $sesi->waktu_buka?->format('H:i:s') ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Jam Selesai Sesi</small><strong>{{ $sesi->waktu_tutup?->format('H:i:s') ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Status Sesi</small><span class="ujmk-status-pill {{ $sesi->status === 'ditutup' ? 'lulus' : ($sesi->isOpen() ? 'aktif' : 'cuti') }}">{{ ucfirst($sesi->status) }}</span></div>
    </div>
</div>

<div class="row g-3">
    @foreach ([
        ['label' => 'Hadir (H)', 'val' => $ringkasan['H']],
        ['label' => 'Izin (I)', 'val' => $ringkasan['I']],
        ['label' => 'Sakit (S)', 'val' => $ringkasan['S']],
        ['label' => 'Alfa (A)', 'val' => $ringkasan['A']],
    ] as $kpi)
        <div class="col-6 col-md-3">
            <div class="ujmk-card ujmk-stat h-100">
                <p class="ujmk-sub small">{{ $kpi['label'] }}</p>
                <p class="ujmk-num">{{ $kpi['val'] }}</p>
            </div>
        </div>
    @endforeach
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('dosen.sesi.kehadiran', $sesi) }}" class="ujmk-filter-grid">
        <div>
            <label for="q" class="ujmk-lbl">Cari Mahasiswa</label>
            <input id="q" type="text" name="q" value="{{ $search }}" class="ujmk-input" placeholder="NIM atau nama mahasiswa">
        </div>
        <div>
            <label for="status" class="ujmk-lbl">Status Presensi</label>
            <select id="status" name="status" class="ujmk-select">
                <option value="">Semua status</option>
                <option value="H" @selected($statusFilter === 'H')>Hadir (H)</option>
                <option value="I" @selected($statusFilter === 'I')>Izin (I)</option>
                <option value="S" @selected($statusFilter === 'S')>Sakit (S)</option>
                <option value="A" @selected($statusFilter === 'A')>Alfa (A)</option>
                @if ($sesi->status !== 'ditutup')
                    <option value="belum" @selected($statusFilter === 'belum')>Belum presensi</option>
                @endif
            </select>
        </div>
        <div class="ujmk-actions">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Terapkan</button>
            <a href="{{ route('dosen.sesi.kehadiran', $sesi) }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <h2>Peserta Wajib Sesi ({{ $rows->total() }} dari {{ $ringkasan['total_peserta'] }})</h2>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th>Mata Kuliah</th>
                    <th>Kelas</th>
                    <th>Tanggal</th>
                    <th>Jam Sesi</th>
                    <th>Status</th>
                    <th>Waktu Presensi</th>
                    <th>Keterangan Koreksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $row['nim'] }}</td>
                        <td>
                            <strong>{{ $row['nama'] }}</strong>
                            @if (($row['status_peserta'] ?? '') === 'keluar')
                                <span class="ujmk-status-pill keluar ms-1">Peserta keluar</span>
                            @endif
                        </td>
                        <td>{{ $row['mata_kuliah'] }}</td>
                        <td class="text-nowrap">{{ $row['kelas'] }}</td>
                        <td class="text-nowrap">{{ $sesi->tanggal?->format('d/m/Y') ?: '-' }}</td>
                        <td class="text-nowrap">{{ $sesi->waktu_buka?->format('H:i') ?: '-' }}–{{ $sesi->waktu_tutup?->format('H:i') ?: '-' }}</td>
                        <td class="text-nowrap">
                            @if ($row['status'])
                                <span class="ujmk-st {{ $row['status'] }}">{{ $row['status_label'] }}</span>
                            @else
                                <span class="ujmk-status-pill mengulang">Belum presensi</span>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ $row['waktu_presensi'] ? $row['waktu_presensi']->format('d/m/Y H:i:s') : '-' }}</td>
                        <td class="small">{{ $row['keterangan_koreksi'] ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Tidak ada data mahasiswa yang sesuai dengan filter pencarian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="ujmk-pagination">
        {{ $rows->links() }}
    </div>
</div>
@endsection
