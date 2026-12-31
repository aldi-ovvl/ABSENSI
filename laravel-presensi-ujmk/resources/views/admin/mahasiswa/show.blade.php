@extends('layouts.app')

@section('title', 'Detail Mahasiswa')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>{{ $mahasiswa->nama_lengkap }}</h1>
            <p class="ujmk-sub">NIM {{ $mahasiswa->nim }} · {{ $mahasiswa->programStudi?->nama }}</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.mahasiswa.edit', $mahasiswa) }}" class="ujmk-btn ujmk-btn-primary">Edit</a>
        <form method="POST" action="{{ route('admin.mahasiswa.toggle-status', $mahasiswa) }}" onsubmit="return confirm('Ubah status aktif mahasiswa ini?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="ujmk-btn {{ $mahasiswa->status === 'nonaktif' ? 'ujmk-btn-ok' : 'ujmk-btn-warn' }}">
                {{ $mahasiswa->status === 'nonaktif' ? 'Aktifkan' : 'Nonaktifkan' }}
            </button>
        </form>
        <a href="{{ route('admin.mahasiswa.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>NIM</small><strong>{{ $mahasiswa->nim }}</strong></div>
        <div class="ujmk-detail-item"><small>Nama Lengkap</small><strong>{{ $mahasiswa->nama_lengkap }}</strong></div>
        <div class="ujmk-detail-item"><small>Program Studi</small><strong>{{ $mahasiswa->programStudi?->kode }} — {{ $mahasiswa->programStudi?->nama }}</strong></div>
        <div class="ujmk-detail-item"><small>Kelas</small><strong>{{ $mahasiswa->kelas?->nama ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Angkatan / Semester</small><strong>{{ $mahasiswa->angkatan }} · Semester {{ $mahasiswa->semester }}</strong></div>
        <div class="ujmk-detail-item"><small>Email</small><strong>{{ $mahasiswa->email ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>No. Telepon</small><strong>{{ $mahasiswa->no_hp ?: '-' }}</strong></div>
        <div class="ujmk-detail-item">
            <small>Akun Pengguna</small>
            @if ($mahasiswa->user)
                <a href="{{ route('admin.akun.show', $mahasiswa->user) }}" class="fw-bold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $mahasiswa->user->username }}</a>
            @else
                <strong>Belum tertaut</strong>
            @endif
        </div>
        <div class="ujmk-detail-item">
            <small>Status Mahasiswa</small>
            <span class="ujmk-status-pill {{ $mahasiswa->status }}">{{ ucfirst($mahasiswa->status) }}</span>
        </div>
        <div class="ujmk-detail-item">
            <small>Ringkasan Kehadiran</small>
            <strong>
                {{ $kehadiran['H'] }}/{{ $kehadiran['total_sesi_ditutup'] }} hadir ({{ $kehadiran['persentase_formatted'] }})
                @if ($kehadiran['memenuhi_batas'] === false)
                    <small class="text-danger ms-1">(Di bawah 75%)</small>
                @endif
            </strong>
        </div>
    </div>
</div>

<div class="ujmk-card">
    <h2>Riwayat Peserta Kelas ({{ $mahasiswa->pesertaKelas->count() }})</h2>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead><tr><th>Mata Kuliah</th><th>Kelas</th><th>Dosen</th><th>Periode</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($mahasiswa->pesertaKelas as $pk)
                    <tr>
                        <td class="fw-semibold">{{ $pk->kelasMataKuliah?->mataKuliah?->nama }}</td>
                        <td>{{ $pk->kelasMataKuliah?->kelas?->nama }}</td>
                        <td>{{ $pk->kelasMataKuliah?->dosen?->nama_gelar }}</td>
                        <td>{{ $pk->kelasMataKuliah?->tahun_ajaran }} · {{ ucfirst((string) $pk->kelasMataKuliah?->semester) }}</td>
                        <td><span class="ujmk-status-pill {{ $pk->status }}">{{ ucfirst($pk->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">Belum terdaftar di kelas mata kuliah mana pun.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="ujmk-card">
    <h2>Riwayat Presensi Terakhir</h2>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead><tr><th>Tanggal</th><th>Mata Kuliah</th><th>Pertemuan</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($mahasiswa->presensi as $pr)
                    <tr>
                        <td>{{ $pr->sesi?->tanggal?->format('d/m/Y') ?: '-' }}</td>
                        <td>{{ $pr->sesi?->jadwal?->kelasMataKuliah?->mataKuliah?->nama ?: '-' }}</td>
                        <td>Ke-{{ $pr->sesi?->pertemuan_ke ?: '-' }}</td>
                        <td><span class="ujmk-st {{ $pr->status }}">{{ $pr->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Belum ada riwayat presensi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($totalPresensi === 0 && $mahasiswa->pesertaKelas->isEmpty())
    <div class="ujmk-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-1 text-danger">Hapus Data Mahasiswa</h2>
                <p class="small text-muted">Mahasiswa ini belum memiliki riwayat kepesertaan maupun presensi.</p>
            </div>
            <form method="POST" action="{{ route('admin.mahasiswa.destroy', $mahasiswa) }}" onsubmit="return confirm('Hapus data mahasiswa ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ujmk-btn ujmk-btn-danger">Hapus</button>
            </form>
        </div>
    </div>
@endif
@endsection
