@extends('layouts.app')

@section('title', 'Laporan Presensi Seluruh Kelas')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 3h9l4 4v14H6zM9 12h7M9 16h7"></path>
            </svg>
        </div>
        <div>
            <h1>Laporan Presensi Seluruh Kelas</h1>
            <p class="ujmk-sub">Laporan lintas program studi, kelas, mata kuliah, dan dosen pengampu menggunakan perhitungan resmi.</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.laporan.csv', request()->query()) }}" class="ujmk-btn">Ekspor CSV</a>
        <a href="{{ route('admin.laporan.print', request()->query()) }}" class="ujmk-btn ujmk-btn-primary">Cetak Laporan</a>
    </div>
</div>

@include('admin.partials.errors')

<div class="row g-3">
    @foreach ([
        ['label' => 'Hadir (H)', 'val' => $summary['H']],
        ['label' => 'Izin (I)', 'val' => $summary['I']],
        ['label' => 'Sakit (S)', 'val' => $summary['S']],
        ['label' => 'Alfa (A)', 'val' => $summary['A']],
        ['label' => 'Rata-rata Kehadiran', 'val' => $summary['persentase_formatted']],
    ] as $kpi)
        <div class="col-6 col-md-4 col-xl">
            <div class="ujmk-card ujmk-stat h-100">
                <p class="ujmk-sub small">{{ $kpi['label'] }}</p>
                <p class="ujmk-num {{ $kpi['label'] === 'Rata-rata Kehadiran' && $summary['memenuhi_batas'] === false ? 'text-danger' : '' }}">{{ $kpi['val'] }}</p>
            </div>
        </div>
    @endforeach
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="program_studi_id" class="ujmk-lbl">Program Studi</label>
            <select id="program_studi_id" name="program_studi_id" class="ujmk-select">
                <option value="">Semua program studi</option>
                @foreach ($programStudiList as $prodi)
                    <option value="{{ $prodi->id }}" @selected((string) ($filters['program_studi_id'] ?? '') === (string) $prodi->id)>{{ $prodi->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="kelas_id" class="ujmk-lbl">Kelas</label>
            <select id="kelas_id" name="kelas_id" class="ujmk-select">
                <option value="">Semua kelas</option>
                @foreach ($kelasList as $kelas)
                    <option value="{{ $kelas->id }}" @selected((string) ($filters['kelas_id'] ?? '') === (string) $kelas->id)>{{ $kelas->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="mata_kuliah_id" class="ujmk-lbl">Mata Kuliah</label>
            <select id="mata_kuliah_id" name="mata_kuliah_id" class="ujmk-select">
                <option value="">Semua mata kuliah</option>
                @foreach ($mataKuliahList as $mk)
                    <option value="{{ $mk->id }}" @selected((string) ($filters['mata_kuliah_id'] ?? '') === (string) $mk->id)>{{ $mk->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="dosen_id" class="ujmk-lbl">Dosen Pengampu</label>
            <select id="dosen_id" name="dosen_id" class="ujmk-select">
                <option value="">Semua dosen</option>
                @foreach ($dosenList as $dsn)
                    <option value="{{ $dsn->id }}" @selected((string) ($filters['dosen_id'] ?? '') === (string) $dsn->id)>{{ $dsn->nama_gelar }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="dari_tanggal" class="ujmk-lbl">Dari Tanggal</label>
            <input id="dari_tanggal" type="date" name="dari_tanggal" value="{{ $filters['dari_tanggal'] ?? '' }}" class="ujmk-input">
        </div>
        <div>
            <label for="sampai_tanggal" class="ujmk-lbl">Sampai Tanggal</label>
            <input id="sampai_tanggal" type="date" name="sampai_tanggal" value="{{ $filters['sampai_tanggal'] ?? '' }}" class="ujmk-input">
        </div>
        <div>
            <label for="q" class="ujmk-lbl">Cari Mahasiswa</label>
            <input id="q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="ujmk-input" placeholder="NIM atau nama">
        </div>
        <div class="ujmk-actions">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('admin.laporan.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="ujmk-toolbar">
        <h2>Data Laporan Presensi ({{ $rows->total() }} baris · {{ $totalSesiUnik }} sesi ditutup)</h2>
        <span class="small ujmk-sub">Izin &amp; Sakit tidak dihitung sebagai Hadir. Ambang batas kehadiran minimal 75%.</span>
    </div>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Program Studi</th>
                    <th>Kelas</th>
                    <th>Mata Kuliah</th>
                    <th>Dosen Pengampu</th>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th class="text-center">H</th>
                    <th class="text-center">I</th>
                    <th class="text-center">S</th>
                    <th class="text-center">A</th>
                    <th class="text-center">Total Wajib</th>
                    <th class="text-end">Persentase</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['program_studi'] }}</td>
                        <td class="text-nowrap">{{ $row['kelas'] }}</td>
                        <td>
                            {{ $row['mata_kuliah'] }}
                            @if (! ($row['penugasan_aktif'] ?? true))
                                <div><span class="ujmk-status-pill nonaktif mt-1">Penugasan nonaktif</span></div>
                            @endif
                        </td>
                        <td>{{ $row['dosen'] }}</td>
                        <td class="fw-semibold text-nowrap">{{ $row['nim'] }}</td>
                        <td>
                            <strong>{{ $row['nama'] }}</strong>
                            @if (($row['status_peserta'] ?? '') === 'keluar')
                                <div><span class="ujmk-status-pill keluar mt-1">Peserta keluar</span></div>
                            @endif
                        </td>
                        <td class="text-center">{{ $row['H'] }}</td>
                        <td class="text-center">{{ $row['I'] }}</td>
                        <td class="text-center">{{ $row['S'] }}</td>
                        <td class="text-center">{{ $row['A'] }}</td>
                        <td class="text-center">{{ $row['total_sesi_ditutup'] }}</td>
                        <td class="text-end fw-bold text-nowrap {{ $row['memenuhi_batas'] === false ? 'text-danger' : '' }}">
                            {{ $row['persentase_formatted'] }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center text-muted py-4">Belum ada data laporan untuk filter yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="ujmk-pagination">
        {{ $rows->links() }}
    </div>
</div>
@endsection
