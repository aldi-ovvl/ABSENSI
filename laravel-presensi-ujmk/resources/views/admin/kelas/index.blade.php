@extends('layouts.app')

@section('title', 'Kelas')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 21h18M5 21V5h14v16M9 9h2M13 9h2M9 13h2M13 13h2"></path>
            </svg>
        </div>
        <div>
            <h1>Kelas</h1>
            <p class="ujmk-sub">Kelola kelas perkuliahan dan keterkaitannya dengan program studi.</p>
        </div>
    </div>
    <a href="{{ route('admin.kelas.create') }}" class="ujmk-btn ujmk-btn-primary">+ Tambah Kelas</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.kelas.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="q" class="ujmk-lbl">Cari Kode / Nama / Tahun Ajaran</label>
            <input id="q" type="text" name="q" value="{{ $search }}" class="ujmk-input" placeholder="Contoh: TI-24-A">
        </div>
        <div>
            <label for="program_studi_id" class="ujmk-lbl">Program Studi</label>
            <select id="program_studi_id" name="program_studi_id" class="ujmk-select">
                <option value="">Semua Program Studi</option>
                @foreach ($programStudiList as $prodi)
                    <option value="{{ $prodi->id }}" @selected((string) $prodiId === (string) $prodi->id)>{{ $prodi->kode }} — {{ $prodi->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="ujmk-lbl">Status</label>
            <select id="status" name="status" class="ujmk-select">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('admin.kelas.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kelas</th>
                    <th>Program Studi</th>
                    <th>Angkatan / Smt</th>
                    <th>Tahun Ajaran</th>
                    <th>Mahasiswa / MK</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kelasList as $kelas)
                    <tr>
                        <td class="fw-bold">{{ $kelas->kode }}</td>
                        <td><a href="{{ route('admin.kelas.show', $kelas) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $kelas->nama }}</a></td>
                        <td>{{ $kelas->programStudi?->kode }} — {{ $kelas->programStudi?->nama }}</td>
                        <td>{{ $kelas->angkatan }} · Smt {{ $kelas->semester_aktif }}</td>
                        <td>{{ $kelas->tahun_ajaran }}</td>
                        <td class="small">{{ $kelas->mahasiswa_count }} mhs · {{ $kelas->penugasan_mata_kuliah_count }} MK</td>
                        <td><span class="ujmk-status-pill {{ $kelas->is_active ? 'aktif' : 'nonaktif' }}">{{ $kelas->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <div class="ujmk-actions">
                                <a href="{{ route('admin.kelas.show', $kelas) }}" class="ujmk-btn ujmk-btn-sm">Detail</a>
                                <a href="{{ route('admin.kelas.edit', $kelas) }}" class="ujmk-btn ujmk-btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.kelas.toggle-status', $kelas) }}" onsubmit="return confirm('Ubah status aktif kelas ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ujmk-btn ujmk-btn-sm {{ $kelas->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                                        {{ $kelas->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data kelas yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $kelasList])
</div>
@endsection
