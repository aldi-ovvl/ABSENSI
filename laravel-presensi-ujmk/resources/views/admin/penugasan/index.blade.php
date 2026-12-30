@extends('layouts.app')

@section('title', 'Penugasan Dosen')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 14l2 2 4-4"></path>
            </svg>
        </div>
        <div>
            <h1>Penugasan Dosen ke Kelas</h1>
            <p class="ujmk-sub">Tetapkan dosen pengampu pada kombinasi kelas, mata kuliah, dan periode akademik.</p>
        </div>
    </div>
    <a href="{{ route('admin.penugasan.create') }}" class="ujmk-btn ujmk-btn-primary">+ Tambah Penugasan</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.penugasan.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="dosen_id" class="ujmk-lbl">Dosen</label>
            <select id="dosen_id" name="dosen_id" class="ujmk-select">
                <option value="">Semua Dosen</option>
                @foreach ($dosenList as $dsn)
                    <option value="{{ $dsn->id }}" @selected((string) $dosenId === (string) $dsn->id)>{{ $dsn->nama_gelar }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="kelas_id" class="ujmk-lbl">Kelas</label>
            <select id="kelas_id" name="kelas_id" class="ujmk-select">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $kelas)
                    <option value="{{ $kelas->id }}" @selected((string) $kelasId === (string) $kelas->id)>{{ $kelas->nama }} ({{ $kelas->programStudi?->kode }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="mata_kuliah_id" class="ujmk-lbl">Mata Kuliah</label>
            <select id="mata_kuliah_id" name="mata_kuliah_id" class="ujmk-select">
                <option value="">Semua Mata Kuliah</option>
                @foreach ($mataKuliahList as $mk)
                    <option value="{{ $mk->id }}" @selected((string) $mataKuliahId === (string) $mk->id)>{{ $mk->kode }} — {{ $mk->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="semester" class="ujmk-lbl">Semester</label>
            <select id="semester" name="semester" class="ujmk-select">
                <option value="">Semua</option>
                @foreach (['ganjil', 'genap', 'pendek'] as $smt)
                    <option value="{{ $smt }}" @selected($semester === $smt)>{{ ucfirst($smt) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tahun_ajaran" class="ujmk-lbl">Tahun Ajaran</label>
            <input id="tahun_ajaran" type="text" name="tahun_ajaran" value="{{ $tahunAjaran }}" class="ujmk-input" placeholder="2026/2027">
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('admin.penugasan.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Mata Kuliah</th>
                    <th>Kelas</th>
                    <th>Dosen Pengampu</th>
                    <th>Periode</th>
                    <th>Peserta / Jadwal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($penugasanList as $item)
                    <tr>
                        <td>
                            <a href="{{ route('admin.penugasan.show', $item) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $item->mataKuliah?->nama }}</a>
                            <div class="small text-muted">{{ $item->mataKuliah?->kode }} · {{ $item->mataKuliah?->sks }} SKS</div>
                        </td>
                        <td>
                            <div>{{ $item->kelas?->nama }}</div>
                            <div class="small text-muted">{{ $item->kelas?->programStudi?->kode }}</div>
                        </td>
                        <td>{{ $item->dosen?->nama_gelar }}</td>
                        <td class="small">{{ $item->tahun_ajaran }} · {{ ucfirst($item->semester) }}</td>
                        <td class="small">{{ $item->mahasiswa_count }} aktif · {{ $item->jadwal_count }} jadwal</td>
                        <td><span class="ujmk-status-pill {{ $item->is_active ? 'aktif' : 'nonaktif' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <div class="ujmk-actions">
                                <a href="{{ route('admin.penugasan.show', $item) }}" class="ujmk-btn ujmk-btn-sm">Detail</a>
                                <a href="{{ route('admin.penugasan.edit', $item) }}" class="ujmk-btn ujmk-btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.penugasan.toggle-status', $item) }}" onsubmit="return confirm('Ubah status aktif penugasan ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ujmk-btn ujmk-btn-sm {{ $item->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                                        {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada penugasan dosen yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $penugasanList])
</div>
@endsection
