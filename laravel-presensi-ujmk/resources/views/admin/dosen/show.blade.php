@extends('layouts.app')

@section('title', 'Detail Dosen')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>{{ $dosen->nama_gelar }}</h1>
            <p class="ujmk-sub">NIDN: {{ $dosen->nidn ?: '-' }} · {{ $dosen->programStudi?->nama ?: 'Umum' }}</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.dosen.edit', $dosen) }}" class="ujmk-btn ujmk-btn-primary">Edit</a>
        <form method="POST" action="{{ route('admin.dosen.toggle-status', $dosen) }}" onsubmit="return confirm('Ubah status aktif dosen ini?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="ujmk-btn {{ $dosen->status === 'nonaktif' ? 'ujmk-btn-ok' : 'ujmk-btn-warn' }}">
                {{ $dosen->status === 'nonaktif' ? 'Aktifkan' : 'Nonaktifkan' }}
            </button>
        </form>
        <a href="{{ route('admin.dosen.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>NIDN</small><strong>{{ $dosen->nidn ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>NIP</small><strong>{{ $dosen->nip ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Nama Lengkap</small><strong>{{ $dosen->nama_gelar }}</strong></div>
        <div class="ujmk-detail-item"><small>Program Studi</small><strong>{{ $dosen->programStudi ? $dosen->programStudi->kode.' — '.$dosen->programStudi->nama : '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Email</small><strong>{{ $dosen->email ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>No. Telepon</small><strong>{{ $dosen->no_hp ?: '-' }}</strong></div>
        <div class="ujmk-detail-item">
            <small>Akun Pengguna</small>
            @if ($dosen->user)
                <a href="{{ route('admin.akun.show', $dosen->user) }}" class="fw-bold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $dosen->user->username }}</a>
            @else
                <strong>Belum tertaut</strong>
            @endif
        </div>
        <div class="ujmk-detail-item">
            <small>Status</small>
            <span class="ujmk-status-pill {{ $dosen->status }}">{{ ucfirst($dosen->status) }}</span>
        </div>
        <div class="ujmk-detail-item"><small>Total Sesi Presensi</small><strong>{{ $totalSesi }} sesi</strong></div>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-toolbar">
        <h2>Riwayat Penugasan Mengajar ({{ $dosen->penugasanMataKuliah->count() }})</h2>
        <a href="{{ route('admin.penugasan.create') }}" class="ujmk-btn ujmk-btn-sm">+ Tambah Penugasan</a>
    </div>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead><tr><th>Mata Kuliah</th><th>Kelas</th><th>Periode</th><th>Jadwal</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($dosen->penugasanMataKuliah as $item)
                    <tr>
                        <td><a href="{{ route('admin.penugasan.show', $item) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $item->mataKuliah?->nama }}</a></td>
                        <td>{{ $item->kelas?->nama }}</td>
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
                    <tr><td colspan="5" class="text-muted">Belum memiliki penugasan mengajar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($totalSesi === 0 && $dosen->penugasanMataKuliah->isEmpty())
    <div class="ujmk-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-1 text-danger">Hapus Data Dosen</h2>
                <p class="small text-muted">Dosen ini belum memiliki riwayat pengajaran maupun sesi presensi.</p>
            </div>
            <form method="POST" action="{{ route('admin.dosen.destroy', $dosen) }}" onsubmit="return confirm('Hapus data dosen ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ujmk-btn ujmk-btn-danger">Hapus</button>
            </form>
        </div>
    </div>
@endif
@endsection
