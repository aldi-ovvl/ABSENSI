@extends('layouts.app')

@section('title', 'Program Studi')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3l9 5-9 5-9-5 9-5zM5 10.5V16c0 2 3 4 7 4s7-2 7-4v-5.5"></path>
            </svg>
        </div>
        <div>
            <h1>Program Studi</h1>
            <p class="ujmk-sub">Kelola data program studi, jenjang, dan status aktif akademik.</p>
        </div>
    </div>
    <a href="{{ route('admin.program-studi.create') }}" class="ujmk-btn ujmk-btn-primary">+ Tambah Program Studi</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.program-studi.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="q" class="ujmk-lbl">Cari Kode / Nama / Fakultas</label>
            <input id="q" type="text" name="q" value="{{ $search }}" class="ujmk-input" placeholder="Contoh: TI atau Teknik">
        </div>
        <div>
            <label for="jenjang" class="ujmk-lbl">Jenjang</label>
            <select id="jenjang" name="jenjang" class="ujmk-select">
                <option value="">Semua Jenjang</option>
                @foreach (['D3', 'D4', 'S1', 'S2', 'S3'] as $opt)
                    <option value="{{ $opt }}" @selected($jenjang === $opt)>{{ $opt }}</option>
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
            <a href="{{ route('admin.program-studi.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Program Studi</th>
                    <th>Jenjang</th>
                    <th>Fakultas</th>
                    <th>Kelas / Mhs / MK</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($programStudiList as $prodi)
                    <tr>
                        <td class="fw-bold">{{ $prodi->kode }}</td>
                        <td>
                            <a href="{{ route('admin.program-studi.show', $prodi) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">
                                {{ $prodi->nama }}
                            </a>
                            @if ($prodi->ketua_prodi)
                                <div class="small text-muted">Ketua: {{ $prodi->ketua_prodi }}</div>
                            @endif
                        </td>
                        <td>{{ $prodi->jenjang }}</td>
                        <td>{{ $prodi->fakultas ?: '-' }}</td>
                        <td class="small">
                            {{ $prodi->kelas_count }} kelas · {{ $prodi->mahasiswa_count }} mhs · {{ $prodi->mata_kuliah_count }} MK
                        </td>
                        <td>
                            <span class="ujmk-status-pill {{ $prodi->is_active ? 'aktif' : 'nonaktif' }}">
                                {{ $prodi->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="ujmk-actions">
                                <a href="{{ route('admin.program-studi.show', $prodi) }}" class="ujmk-btn ujmk-btn-sm">Detail</a>
                                <a href="{{ route('admin.program-studi.edit', $prodi) }}" class="ujmk-btn ujmk-btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.program-studi.toggle-status', $prodi) }}" onsubmit="return confirm('Ubah status aktif program studi ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ujmk-btn ujmk-btn-sm {{ $prodi->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                                        {{ $prodi->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data program studi yang sesuai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $programStudiList])
</div>
@endsection
