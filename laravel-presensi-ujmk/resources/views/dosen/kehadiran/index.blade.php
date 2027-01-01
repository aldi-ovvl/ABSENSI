@extends('layouts.app')

@section('title', 'Daftar Kehadiran Per Sesi')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 4h16v16H4zM8 12l3 3 5-6"></path>
            </svg>
        </div>
        <div>
            <h1>Daftar Kehadiran Per Sesi</h1>
            <p class="ujmk-sub">Pilih sesi perkuliahan dari kelas yang Anda ampu untuk melihat daftar kehadiran lengkap mahasiswa.</p>
        </div>
    </div>
    <a href="{{ route('dosen.rekap.index') }}" class="ujmk-btn">Rekap Per Kelas</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('dosen.kehadiran.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="kelas_id" class="ujmk-lbl">Kelas</label>
            <select id="kelas_id" name="kelas_id" class="ujmk-select">
                <option value="">Semua kelas saya</option>
                @foreach ($kelasList as $kelas)
                    <option value="{{ $kelas->id }}" @selected((string) $kelasFilter === (string) $kelas->id)>{{ $kelas->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="mata_kuliah_id" class="ujmk-lbl">Mata Kuliah</label>
            <select id="mata_kuliah_id" name="mata_kuliah_id" class="ujmk-select">
                <option value="">Semua mata kuliah saya</option>
                @foreach ($mataKuliahList as $mk)
                    <option value="{{ $mk->id }}" @selected((string) $mkFilter === (string) $mk->id)>{{ $mk->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="ujmk-actions">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('dosen.kehadiran.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <h2>Daftar Sesi Perkuliahan ({{ $sesiList->total() }})</h2>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Mata Kuliah &amp; Kelas</th>
                    <th>Pertemuan</th>
                    <th>Waktu Sesi</th>
                    <th>Status</th>
                    <th>Catatan Presensi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sesiList as $sesi)
                    @php
                        $kmk = $sesi->jadwal?->kelasMataKuliah;
                        $statusClass = match ($sesi->status) {
                            'dibuka' => $sesi->isOpen() ? 'aktif' : 'cuti',
                            'ditutup' => 'lulus',
                            'dibatalkan' => 'nonaktif',
                            default => 'mengulang',
                        };
                    @endphp
                    <tr>
                        <td class="text-nowrap">{{ $sesi->tanggal?->format('d/m/Y') ?: '-' }}</td>
                        <td>
                            <strong>{{ $kmk?->mataKuliah?->nama ?: '-' }}</strong>
                            @if ($kmk && ! $kmk->is_active)
                                <span class="ujmk-status-pill nonaktif ms-1">Penugasan nonaktif</span>
                            @endif
                            <br>
                            <small class="ujmk-sub">{{ $kmk?->kelas?->nama ?: '-' }}</small>
                        </td>
                        <td>Ke-{{ $sesi->pertemuan_ke }}</td>
                        <td class="text-nowrap">{{ $sesi->waktu_buka?->format('H:i') ?: '-' }}–{{ $sesi->waktu_tutup?->format('H:i') ?: '-' }}</td>
                        <td><span class="ujmk-status-pill {{ $statusClass }}">{{ ucfirst($sesi->status) }}</span></td>
                        <td>{{ $sesi->presensi_count }} mahasiswa</td>
                        <td class="text-nowrap">
                            <a href="{{ route('dosen.sesi.kehadiran', $sesi) }}" class="ujmk-btn ujmk-btn-sm ujmk-btn-primary">Lihat Daftar</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada sesi perkuliahan untuk filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="ujmk-pagination">
        {{ $sesiList->links() }}
    </div>
</div>
@endsection
