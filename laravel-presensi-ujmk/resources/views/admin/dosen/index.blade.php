@extends('layouts.app')

@section('title', 'Data Dosen')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 4h18v12H3zM8 21h8M12 16v5"></path>
            </svg>
        </div>
        <div>
            <h1>Data Dosen</h1>
            <p class="ujmk-sub">Kelola identitas dosen, NIDN, program studi, dan status aktif mengajar.</p>
        </div>
    </div>
    <a href="{{ route('admin.dosen.create') }}" class="ujmk-btn ujmk-btn-primary">+ Tambah Dosen</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.dosen.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="q" class="ujmk-lbl">Cari Nama / NIDN / NIP / Email</label>
            <input id="q" type="text" name="q" value="{{ $search }}" class="ujmk-input" placeholder="Contoh: 0801018501">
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
                @foreach (['aktif', 'cuti', 'nonaktif'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('admin.dosen.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>NIDN / NIP</th>
                    <th>Nama Lengkap</th>
                    <th>Program Studi</th>
                    <th>Kontak</th>
                    <th>Penugasan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dosenList as $dsn)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $dsn->nidn ?: '-' }}</div>
                            @if ($dsn->nip)<div class="small text-muted">NIP: {{ $dsn->nip }}</div>@endif
                        </td>
                        <td>
                            <a href="{{ route('admin.dosen.show', $dsn) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $dsn->nama_gelar }}</a>
                            <div class="small text-muted">
                                Akun: {{ $dsn->user?->username ?: 'Belum tertaut' }}
                            </div>
                        </td>
                        <td>{{ $dsn->programStudi ? $dsn->programStudi->kode.' — '.$dsn->programStudi->nama : '-' }}</td>
                        <td class="small">
                            <div>{{ $dsn->email ?: '-' }}</div>
                            <div class="text-muted">{{ $dsn->no_hp ?: '-' }}</div>
                        </td>
                        <td class="small">{{ $dsn->penugasan_mata_kuliah_count }} kelas · {{ $dsn->sesi_presensi_count }} sesi</td>
                        <td><span class="ujmk-status-pill {{ $dsn->status }}">{{ ucfirst($dsn->status) }}</span></td>
                        <td>
                            <div class="ujmk-actions">
                                <a href="{{ route('admin.dosen.show', $dsn) }}" class="ujmk-btn ujmk-btn-sm">Detail</a>
                                <a href="{{ route('admin.dosen.edit', $dsn) }}" class="ujmk-btn ujmk-btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.dosen.toggle-status', $dsn) }}" onsubmit="return confirm('Ubah status aktif dosen ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ujmk-btn ujmk-btn-sm {{ $dsn->status === 'nonaktif' ? 'ujmk-btn-ok' : 'ujmk-btn-warn' }}">
                                        {{ $dsn->status === 'nonaktif' ? 'Aktifkan' : 'Nonaktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data dosen yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $dosenList])
</div>
@endsection
