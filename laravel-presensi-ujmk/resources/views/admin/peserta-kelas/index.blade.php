@extends('layouts.app')

@section('title', 'Peserta Kelas')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8zM23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"></path>
            </svg>
        </div>
        <div>
            <h1>Peserta Kelas</h1>
            <p class="ujmk-sub">Daftarkan mahasiswa ke kelas mata kuliah. Mengeluarkan peserta hanya mengubah status menjadi keluar agar riwayat tetap aman.</p>
        </div>
    </div>
    <a href="{{ route('admin.peserta-kelas.create') }}" class="ujmk-btn ujmk-btn-primary">+ Tambah Peserta</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.peserta-kelas.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="q" class="ujmk-lbl">Cari NIM / Nama Mahasiswa</label>
            <input id="q" type="text" name="q" value="{{ $search }}" class="ujmk-input" placeholder="Contoh: 24TI087">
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
            <label for="status" class="ujmk-lbl">Status Peserta</label>
            <select id="status" name="status" class="ujmk-select">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="mengulang" @selected($status === 'mengulang')>Mengulang</option>
                <option value="keluar" @selected($status === 'keluar')>Keluar</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('admin.peserta-kelas.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Mata Kuliah</th>
                    <th>Kelas / Periode</th>
                    <th>Tgl Daftar</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesertaList as $pk)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $pk->mahasiswa?->nama_lengkap }}</div>
                            <div class="small text-muted">{{ $pk->mahasiswa?->nim }} · {{ $pk->mahasiswa?->programStudi?->kode }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $pk->kelasMataKuliah?->mataKuliah?->nama }}</div>
                            <div class="small text-muted">{{ $pk->kelasMataKuliah?->dosen?->nama_gelar }}</div>
                        </td>
                        <td class="small">
                            <div>{{ $pk->kelasMataKuliah?->kelas?->nama }}</div>
                            <div class="text-muted">{{ $pk->kelasMataKuliah?->tahun_ajaran }} · {{ ucfirst((string) $pk->kelasMataKuliah?->semester) }}</div>
                        </td>
                        <td class="small">{{ $pk->tanggal_daftar?->format('d/m/Y') ?: '-' }}</td>
                        <td><span class="ujmk-status-pill {{ $pk->status }}">{{ ucfirst($pk->status) }}</span></td>
                        <td>
                            <div class="ujmk-actions">
                                <a href="{{ route('admin.peserta-kelas.edit', $pk) }}" class="ujmk-btn ujmk-btn-sm">Edit</a>
                                @if ($pk->status !== 'keluar')
                                    <form method="POST" action="{{ route('admin.peserta-kelas.keluarkan', $pk) }}" onsubmit="return confirm('Tandai mahasiswa ini sebagai keluar? Riwayat presensi tetap tersimpan.')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="ujmk-btn ujmk-btn-sm ujmk-btn-warn">Keluarkan</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.peserta-kelas.aktifkan', $pk) }}" onsubmit="return confirm('Aktifkan kembali mahasiswa ini di kelas?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="ujmk-btn ujmk-btn-sm ujmk-btn-ok">Aktifkan</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data peserta kelas yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $pesertaList])
</div>
@endsection
