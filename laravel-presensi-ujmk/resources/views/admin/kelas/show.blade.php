@extends('layouts.app')

@section('title', 'Detail Kelas')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>{{ $kelas->nama }}</h1>
            <p class="ujmk-sub">{{ $kelas->kode }} · {{ $kelas->programStudi?->nama }}</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.kelas.edit', $kelas) }}" class="ujmk-btn ujmk-btn-primary">Edit</a>
        <form method="POST" action="{{ route('admin.kelas.toggle-status', $kelas) }}" onsubmit="return confirm('Ubah status aktif kelas ini?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="ujmk-btn {{ $kelas->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                {{ $kelas->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
        </form>
        <a href="{{ route('admin.kelas.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>Kode Kelas</small><strong>{{ $kelas->kode }}</strong></div>
        <div class="ujmk-detail-item"><small>Nama Kelas</small><strong>{{ $kelas->nama }}</strong></div>
        <div class="ujmk-detail-item"><small>Program Studi</small><strong>{{ $kelas->programStudi?->kode }} — {{ $kelas->programStudi?->nama }}</strong></div>
        <div class="ujmk-detail-item"><small>Angkatan</small><strong>{{ $kelas->angkatan }}</strong></div>
        <div class="ujmk-detail-item"><small>Semester Aktif</small><strong>{{ $kelas->semester_aktif }}</strong></div>
        <div class="ujmk-detail-item"><small>Tahun Ajaran</small><strong>{{ $kelas->tahun_ajaran }}</strong></div>
        <div class="ujmk-detail-item">
            <small>Status</small>
            <span class="ujmk-status-pill {{ $kelas->is_active ? 'aktif' : 'nonaktif' }}">{{ $kelas->is_active ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-toolbar">
        <h2>Penugasan Mata Kuliah ({{ $kelas->penugasanMataKuliah->count() }})</h2>
        <a href="{{ route('admin.penugasan.create') }}" class="ujmk-btn ujmk-btn-sm">+ Tugaskan Dosen</a>
    </div>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead><tr><th>Mata Kuliah</th><th>Dosen</th><th>Periode</th><th>Jadwal</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($kelas->penugasanMataKuliah as $item)
                    <tr>
                        <td><a href="{{ route('admin.penugasan.show', $item) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $item->mataKuliah?->nama }}</a></td>
                        <td>{{ $item->dosen?->nama_gelar }}</td>
                        <td>{{ $item->tahun_ajaran }} · {{ ucfirst($item->semester) }}</td>
                        <td class="small">
                            @forelse ($item->jadwal as $j)
                                <div>{{ $j->hari }} {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }} {{ $j->ruangan ? "({$j->ruangan})" : '' }}</div>
                            @empty
                                <span class="text-muted">Belum dijadwalkan</span>
                            @endforelse
                        </td>
                        <td><span class="ujmk-status-pill {{ $item->is_active ? 'aktif' : 'nonaktif' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">Belum ada mata kuliah ditugaskan pada kelas ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="ujmk-card">
    <h2>Daftar Mahasiswa ({{ $kelas->mahasiswa->count() }})</h2>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead><tr><th>NIM</th><th>Nama Lengkap</th><th>Email</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($kelas->mahasiswa as $mhs)
                    <tr>
                        <td class="fw-semibold">{{ $mhs->nim }}</td>
                        <td><a href="{{ route('admin.mahasiswa.show', $mhs) }}" class="text-decoration-none fw-semibold" style="color:var(--ujmk-maroon);">{{ $mhs->nama_lengkap }}</a></td>
                        <td>{{ $mhs->email ?: '-' }}</td>
                        <td><span class="ujmk-status-pill {{ $mhs->status }}">{{ ucfirst($mhs->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Belum ada mahasiswa di kelas ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($kelas->mahasiswa->isEmpty() && $kelas->penugasanMataKuliah->isEmpty())
    <div class="ujmk-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-1 text-danger">Hapus Kelas</h2>
                <p class="small text-muted">Kelas ini belum memiliki mahasiswa atau riwayat akademik.</p>
            </div>
            <form method="POST" action="{{ route('admin.kelas.destroy', $kelas) }}" onsubmit="return confirm('Hapus kelas ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ujmk-btn ujmk-btn-danger">Hapus</button>
            </form>
        </div>
    </div>
@endif
@endsection
