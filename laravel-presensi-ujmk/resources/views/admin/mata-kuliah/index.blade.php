@extends('layouts.app')

@section('title', 'Mata Kuliah')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 5a2 2 0 012-2h13v18H6a2 2 0 01-2-2zM4 19a2 2 0 012-2h13"></path>
            </svg>
        </div>
        <div>
            <h1>Mata Kuliah</h1>
            <p class="ujmk-sub">Kelola katalog mata kuliah, SKS, dan semester rekomendasi.</p>
        </div>
    </div>
    <a href="{{ route('admin.mata-kuliah.create') }}" class="ujmk-btn ujmk-btn-primary">+ Tambah Mata Kuliah</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.mata-kuliah.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="q" class="ujmk-lbl">Cari Kode / Nama Mata Kuliah</label>
            <input id="q" type="text" name="q" value="{{ $search }}" class="ujmk-input" placeholder="Contoh: MPPL atau Basis Data">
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
            <a href="{{ route('admin.mata-kuliah.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Mata Kuliah</th>
                    <th>Program Studi</th>
                    <th>SKS</th>
                    <th>Semester</th>
                    <th>Penugasan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mataKuliahList as $mk)
                    <tr>
                        <td class="fw-bold">{{ $mk->kode }}</td>
                        <td><a href="{{ route('admin.mata-kuliah.show', $mk) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $mk->nama }}</a></td>
                        <td>{{ $mk->programStudi?->kode }} — {{ $mk->programStudi?->nama }}</td>
                        <td>{{ $mk->sks }}</td>
                        <td>Smt {{ $mk->semester_rekomendasi }}</td>
                        <td>{{ $mk->penugasan_kelas_count }} kelas</td>
                        <td><span class="ujmk-status-pill {{ $mk->is_active ? 'aktif' : 'nonaktif' }}">{{ $mk->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <div class="ujmk-actions">
                                <a href="{{ route('admin.mata-kuliah.show', $mk) }}" class="ujmk-btn ujmk-btn-sm">Detail</a>
                                <a href="{{ route('admin.mata-kuliah.edit', $mk) }}" class="ujmk-btn ujmk-btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.mata-kuliah.toggle-status', $mk) }}" onsubmit="return confirm('Ubah status aktif mata kuliah ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ujmk-btn ujmk-btn-sm {{ $mk->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                                        {{ $mk->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data mata kuliah yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $mataKuliahList])
</div>
@endsection
