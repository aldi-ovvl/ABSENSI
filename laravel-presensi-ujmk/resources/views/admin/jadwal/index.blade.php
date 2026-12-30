@extends('layouts.app')

@section('title', 'Jadwal Perkuliahan')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"></path>
            </svg>
        </div>
        <div>
            <h1>Jadwal Perkuliahan</h1>
            <p class="ujmk-sub">Dilengkapi validasi bentrok dosen, kelas, dan ruangan pada periode akademik yang sama.</p>
        </div>
    </div>
    <a href="{{ route('admin.jadwal.create') }}" class="ujmk-btn ujmk-btn-primary">+ Tambah Jadwal</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.jadwal.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="hari" class="ujmk-lbl">Hari</label>
            <select id="hari" name="hari" class="ujmk-select">
                <option value="">Semua Hari</option>
                @foreach ($hariList as $h)
                    <option value="{{ $h }}" @selected($hari === $h)>{{ $h }}</option>
                @endforeach
            </select>
        </div>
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
                    <option value="{{ $kelas->id }}" @selected((string) $kelasId === (string) $kelas->id)>{{ $kelas->nama }}</option>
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
            <label for="status" class="ujmk-lbl">Status</label>
            <select id="status" name="status" class="ujmk-select">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('admin.jadwal.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Hari &amp; Jam</th>
                    <th>Mata Kuliah</th>
                    <th>Kelas / Periode</th>
                    <th>Dosen</th>
                    <th>Ruangan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jadwalList as $j)
                    <tr>
                        <td>
                            <div class="fw-bold" style="color:var(--ujmk-maroon);">{{ $j->hari }}</div>
                            <div class="small fw-semibold">{{ substr($j->jam_mulai, 0, 5) }} – {{ substr($j->jam_selesai, 0, 5) }}</div>
                        </td>
                        <td>
                            <a href="{{ route('admin.jadwal.show', $j) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-ink);">{{ $j->kelasMataKuliah?->mataKuliah?->nama }}</a>
                            <div class="small text-muted">{{ $j->kelasMataKuliah?->mataKuliah?->kode }}</div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold">{{ $j->kelasMataKuliah?->kelas?->nama }}</div>
                            <div class="text-muted">{{ $j->kelasMataKuliah?->tahun_ajaran }} · {{ ucfirst((string) $j->kelasMataKuliah?->semester) }}</div>
                        </td>
                        <td class="small">{{ $j->kelasMataKuliah?->dosen?->nama_gelar }}</td>
                        <td class="small">
                            <div>{{ $j->ruangan ?: '-' }}</div>
                            @if ($j->gedung)<div class="text-muted">{{ $j->gedung }}</div>@endif
                        </td>
                        <td><span class="ujmk-status-pill {{ $j->is_active ? 'aktif' : 'nonaktif' }}">{{ $j->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <div class="ujmk-actions">
                                <a href="{{ route('admin.jadwal.show', $j) }}" class="ujmk-btn ujmk-btn-sm">Detail</a>
                                <a href="{{ route('admin.jadwal.edit', $j) }}" class="ujmk-btn ujmk-btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.jadwal.toggle-status', $j) }}" onsubmit="return confirm('Ubah status aktif jadwal ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ujmk-btn ujmk-btn-sm {{ $j->is_active ? 'ujmk-btn-warn' : 'ujmk-btn-ok' }}">
                                        {{ $j->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada jadwal perkuliahan yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $jadwalList])
</div>
@endsection
