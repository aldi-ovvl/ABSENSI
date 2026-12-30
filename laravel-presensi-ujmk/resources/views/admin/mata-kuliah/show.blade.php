@extends('layouts.app')

@section('title', 'Detail Mata Kuliah')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>{{ $mataKuliah->nama }}</h1>
            <p class="ujmk-sub">{{ $mataKuliah->kode }} · {{ $mataKuliah->sks }} SKS · Semester {{ $mataKuliah->semester_rekomendasi }}</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.mata-kuliah.edit', $mataKuliah) }}" class="ujmk-btn ujmk-btn-primary">Edit</a>
        <form method="POST" action="{{ route('admin.mata-kuliah.toggle-status', $mataKuliah) }}" onsubmit="return confirm('Ubah status aktif mata kuliah ini?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="ujmk-btn {{ $mataKuliah->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                {{ $mataKuliah->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
        </form>
        <a href="{{ route('admin.mata-kuliah.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>Kode</small><strong>{{ $mataKuliah->kode }}</strong></div>
        <div class="ujmk-detail-item"><small>Nama Mata Kuliah</small><strong>{{ $mataKuliah->nama }}</strong></div>
        <div class="ujmk-detail-item"><small>Program Studi</small><strong>{{ $mataKuliah->programStudi?->kode }} — {{ $mataKuliah->programStudi?->nama }}</strong></div>
        <div class="ujmk-detail-item"><small>SKS</small><strong>{{ $mataKuliah->sks }}</strong></div>
        <div class="ujmk-detail-item"><small>Semester Rekomendasi</small><strong>{{ $mataKuliah->semester_rekomendasi }}</strong></div>
        <div class="ujmk-detail-item">
            <small>Status</small>
            <span class="ujmk-status-pill {{ $mataKuliah->is_active ? 'aktif' : 'nonaktif' }}">{{ $mataKuliah->is_active ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
    </div>
    @if ($mataKuliah->deskripsi)
        <div class="pt-2 border-top" style="border-color:#F7E4EA!important;">
            <small class="text-muted fw-semibold">Deskripsi</small>
            <p class="mt-1">{{ $mataKuliah->deskripsi }}</p>
        </div>
    @endif
</div>

<div class="ujmk-card">
    <h2>Penugasan di Kelas ({{ $mataKuliah->penugasanKelas->count() }})</h2>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead><tr><th>Kelas</th><th>Dosen Pengampu</th><th>Periode</th><th>Jadwal</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($mataKuliah->penugasanKelas as $item)
                    <tr>
                        <td><a href="{{ route('admin.penugasan.show', $item) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $item->kelas?->nama }}</a></td>
                        <td>{{ $item->dosen?->nama_gelar }}</td>
                        <td>{{ $item->tahun_ajaran }} · {{ ucfirst($item->semester) }}</td>
                        <td class="small">
                            @forelse ($item->jadwal as $j)
                                <div>{{ $j->hari }} {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }}</div>
                            @empty
                                <span class="text-muted">Belum dijadwalkan</span>
                            @endforelse
                        </td>
                        <td><span class="ujmk-status-pill {{ $item->is_active ? 'aktif' : 'nonaktif' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">Belum digunakan pada penugasan kelas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($mataKuliah->penugasanKelas->isEmpty())
    <div class="ujmk-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-1 text-danger">Hapus Mata Kuliah</h2>
                <p class="small text-muted">Mata kuliah ini belum digunakan di kelas atau riwayat presensi.</p>
            </div>
            <form method="POST" action="{{ route('admin.mata-kuliah.destroy', $mataKuliah) }}" onsubmit="return confirm('Hapus mata kuliah ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ujmk-btn ujmk-btn-danger">Hapus</button>
            </form>
        </div>
    </div>
@endif
@endsection
