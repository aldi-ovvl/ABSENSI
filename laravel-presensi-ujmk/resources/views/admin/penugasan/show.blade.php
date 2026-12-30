@extends('layouts.app')

@section('title', 'Detail Penugasan Dosen')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>{{ $penugasan->mataKuliah?->nama }}</h1>
            <p class="ujmk-sub">{{ $penugasan->kelas?->nama }} · {{ $penugasan->tahun_ajaran }} ({{ ucfirst($penugasan->semester) }})</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.penugasan.edit', $penugasan) }}" class="ujmk-btn ujmk-btn-primary">Edit</a>
        <form method="POST" action="{{ route('admin.penugasan.toggle-status', $penugasan) }}" onsubmit="return confirm('Ubah status aktif penugasan ini?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="ujmk-btn {{ $penugasan->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                {{ $penugasan->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
        </form>
        <a href="{{ route('admin.penugasan.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-card">
    @if ($terkunci ?? false)
        <div class="ujmk-alert" role="alert">
            Penugasan ini sudah memiliki sesi presensi sehingga <strong>Kelas</strong>, <strong>Mata Kuliah</strong>, dan <strong>Dosen</strong> dikunci. Buat penugasan baru jika diperlukan perubahan.
        </div>
    @endif
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>Mata Kuliah</small><strong>{{ $penugasan->mataKuliah?->kode }} — {{ $penugasan->mataKuliah?->nama }}</strong></div>
        <div class="ujmk-detail-item"><small>Kelas</small><strong>{{ $penugasan->kelas?->nama }} ({{ $penugasan->kelas?->programStudi?->kode }})</strong></div>
        <div class="ujmk-detail-item"><small>Dosen Pengampu</small><strong>{{ $penugasan->dosen?->nama_gelar }}</strong></div>
        <div class="ujmk-detail-item"><small>Periode Akademik</small><strong>{{ $penugasan->tahun_ajaran }} · {{ ucfirst($penugasan->semester) }}</strong></div>
        <div class="ujmk-detail-item">
            <small>Status</small>
            <span class="ujmk-status-pill {{ $penugasan->is_active ? 'aktif' : 'nonaktif' }}">{{ $penugasan->is_active ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        <div class="ujmk-detail-item"><small>Riwayat Sesi Presensi</small><strong>{{ $totalSesi }} sesi</strong></div>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-toolbar">
        <h2>Jadwal Perkuliahan ({{ $penugasan->jadwal->count() }})</h2>
        <a href="{{ route('admin.jadwal.create', ['kelas_mata_kuliah_id' => $penugasan->id]) }}" class="ujmk-btn ujmk-btn-sm">+ Tambah Jadwal</a>
    </div>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead><tr><th>Hari</th><th>Jam</th><th>Ruangan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($penugasan->jadwal as $j)
                    <tr>
                        <td class="fw-semibold">{{ $j->hari }}</td>
                        <td>{{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }}</td>
                        <td>{{ $j->ruangan ?: '-' }}</td>
                        <td><span class="ujmk-status-pill {{ $j->is_active ? 'aktif' : 'nonaktif' }}">{{ $j->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td><a href="{{ route('admin.jadwal.edit', $j) }}" class="ujmk-btn ujmk-btn-sm">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">Belum ada jadwal perkuliahan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-toolbar">
        <h2>Peserta Kelas ({{ $penugasan->peserta->count() }})</h2>
        <a href="{{ route('admin.peserta-kelas.create', ['kelas_mata_kuliah_id' => $penugasan->id]) }}" class="ujmk-btn ujmk-btn-sm">+ Tambah Peserta</a>
    </div>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead><tr><th>NIM</th><th>Nama Mahasiswa</th><th>Tanggal Daftar</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($penugasan->peserta as $pk)
                    <tr>
                        <td class="fw-semibold">{{ $pk->mahasiswa?->nim }}</td>
                        <td>{{ $pk->mahasiswa?->nama_lengkap }}</td>
                        <td>{{ $pk->tanggal_daftar?->format('d/m/Y') ?: '-' }}</td>
                        <td><span class="ujmk-status-pill {{ $pk->status }}">{{ ucfirst($pk->status) }}</span></td>
                        <td><a href="{{ route('admin.peserta-kelas.edit', $pk) }}" class="ujmk-btn ujmk-btn-sm">Ubah Status</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">Belum ada mahasiswa terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($totalSesi === 0 && $penugasan->peserta->isEmpty() && $penugasan->jadwal->isEmpty())
    <div class="ujmk-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-1 text-danger">Hapus Penugasan</h2>
                <p class="small text-muted">Penugasan ini belum memiliki jadwal, peserta, maupun riwayat presensi.</p>
            </div>
            <form method="POST" action="{{ route('admin.penugasan.destroy', $penugasan) }}" onsubmit="return confirm('Hapus penugasan ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ujmk-btn ujmk-btn-danger">Hapus</button>
            </form>
        </div>
    </div>
@endif
@endsection
