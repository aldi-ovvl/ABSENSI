@extends('layouts.app')

@section('title', 'Detail Program Studi')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>{{ $programStudi->nama }}</h1>
            <p class="ujmk-sub">Kode {{ $programStudi->kode }} · Jenjang {{ $programStudi->jenjang }}</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.program-studi.edit', $programStudi) }}" class="ujmk-btn ujmk-btn-primary">Edit</a>
        <form method="POST" action="{{ route('admin.program-studi.toggle-status', $programStudi) }}" onsubmit="return confirm('Ubah status aktif program studi ini?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="ujmk-btn {{ $programStudi->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                {{ $programStudi->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
        </form>
        <a href="{{ route('admin.program-studi.index') }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-card">
    <div class="ujmk-detail-grid">
        <div class="ujmk-detail-item"><small>Kode</small><strong>{{ $programStudi->kode }}</strong></div>
        <div class="ujmk-detail-item"><small>Nama</small><strong>{{ $programStudi->nama }}</strong></div>
        <div class="ujmk-detail-item"><small>Jenjang</small><strong>{{ $programStudi->jenjang }}</strong></div>
        <div class="ujmk-detail-item"><small>Fakultas</small><strong>{{ $programStudi->fakultas ?: '-' }}</strong></div>
        <div class="ujmk-detail-item"><small>Ketua Prodi</small><strong>{{ $programStudi->ketua_prodi ?: '-' }}</strong></div>
        <div class="ujmk-detail-item">
            <small>Status</small>
            <span class="ujmk-status-pill {{ $programStudi->is_active ? 'aktif' : 'nonaktif' }}">
                {{ $programStudi->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
        <div class="ujmk-detail-item"><small>Ringkasan Relasi</small><strong>{{ $programStudi->kelas_count }} kelas · {{ $programStudi->mahasiswa_count }} mhs · {{ $programStudi->dosen_count }} dosen · {{ $programStudi->mata_kuliah_count }} MK</strong></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="ujmk-card h-100">
            <h2>Daftar Kelas ({{ $kelasList->count() }})</h2>
            <div class="table-responsive">
                <table class="table ujmk-table mb-0">
                    <thead><tr><th>Kode</th><th>Kelas</th><th>Mahasiswa</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($kelasList as $kelas)
                            <tr>
                                <td class="fw-semibold">{{ $kelas->kode }}</td>
                                <td><a href="{{ route('admin.kelas.show', $kelas) }}" class="text-decoration-none fw-semibold" style="color:var(--ujmk-maroon);">{{ $kelas->nama }}</a></td>
                                <td>{{ $kelas->mahasiswa_count }}</td>
                                <td><span class="ujmk-status-pill {{ $kelas->is_active ? 'aktif' : 'nonaktif' }}">{{ $kelas->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Belum ada kelas terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="ujmk-card h-100">
            <h2>Daftar Mata Kuliah ({{ $mataKuliahList->count() }})</h2>
            <div class="table-responsive">
                <table class="table ujmk-table mb-0">
                    <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Smt</th></tr></thead>
                    <tbody>
                        @forelse ($mataKuliahList as $mk)
                            <tr>
                                <td class="fw-semibold">{{ $mk->kode }}</td>
                                <td><a href="{{ route('admin.mata-kuliah.show', $mk) }}" class="text-decoration-none fw-semibold" style="color:var(--ujmk-maroon);">{{ $mk->nama }}</a></td>
                                <td>{{ $mk->sks }}</td>
                                <td>{{ $mk->semester_rekomendasi }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Belum ada mata kuliah terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if ($programStudi->kelas_count === 0 && $programStudi->mahasiswa_count === 0 && $programStudi->dosen_count === 0 && $programStudi->mata_kuliah_count === 0)
    <div class="ujmk-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-1 text-danger">Hapus Program Studi</h2>
                <p class="small text-muted">Data ini belum memiliki relasi akademik sehingga dapat dihapus.</p>
            </div>
            <form method="POST" action="{{ route('admin.program-studi.destroy', $programStudi) }}" onsubmit="return confirm('Hapus program studi ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="ujmk-btn ujmk-btn-danger">Hapus</button>
            </form>
        </div>
    </div>
@endif
@endsection
