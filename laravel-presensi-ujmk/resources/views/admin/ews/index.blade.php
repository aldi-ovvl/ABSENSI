@extends('layouts.app')

@section('title', 'Early Warning System (EWS)')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0zM12 9v4M12 17h.01"></path>
            </svg>
        </div>
        <div>
            <h1>Early Warning System (EWS)</h1>
            <p class="ujmk-sub">Daftar mahasiswa per mata kuliah dengan persentase kehadiran di bawah {{ number_format($ambangBatas, 0) }}% pada sesi wajib yang telah ditutup.</p>
        </div>
    </div>
    <div class="ujmk-actions">
        <a href="{{ route('admin.ews.csv', request()->query()) }}" class="ujmk-btn ujmk-btn-primary">Ekspor CSV</a>
        <a href="{{ route('admin.dashboard') }}" class="ujmk-btn">Dashboard</a>
    </div>
</div>

@include('admin.partials.errors')

<div class="row g-3">
    <div class="col-6 col-md-3">
        <div class="ujmk-card ujmk-stat h-100">
            <p class="ujmk-sub small">Kasus &lt; {{ number_format($ambangBatas, 0) }}%</p>
            <p class="ujmk-num {{ $totalKasus > 0 ? 'text-danger' : '' }}">{{ $totalKasus }}</p>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ujmk-card ujmk-stat h-100">
            <p class="ujmk-sub small">Mahasiswa Unik</p>
            <p class="ujmk-num">{{ $totalMahasiswa }}</p>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ujmk-card ujmk-stat h-100">
            <p class="ujmk-sub small">Total Alfa (A)</p>
            <p class="ujmk-num">{{ $summary['A'] }}</p>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ujmk-card ujmk-stat h-100">
            <p class="ujmk-sub small">Rata-rata Kasus</p>
            <p class="ujmk-num {{ $summary['memenuhi_batas'] === false ? 'text-danger' : '' }}">{{ $summary['persentase_formatted'] }}</p>
        </div>
    </div>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.ews.index') }}" class="ujmk-filter-grid">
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
        <div class="ujmk-actions">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('admin.ews.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="ujmk-toolbar">
        <h2>Daftar Peringatan Kehadiran ({{ $rows->total() }} baris)</h2>
        <span class="small ujmk-sub">Rumus resmi: Hadir / Sesi Wajib Tertutup × 100%. Izin &amp; Sakit tidak dihitung Hadir; tanpa catatan pada sesi tertutup dihitung Alfa.</span>
    </div>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th>Program Studi</th>
                    <th>Kelas</th>
                    <th>Mata Kuliah</th>
                    <th>Dosen Pengampu</th>
                    <th class="text-center">Total Wajib Tertutup</th>
                    <th class="text-center">H</th>
                    <th class="text-center">I</th>
                    <th class="text-center">S</th>
                    <th class="text-center">A</th>
                    <th class="text-end">Persentase</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $row['nim'] }}</td>
                        <td>
                            <strong>{{ $row['nama'] }}</strong>
                            @if (($row['status_peserta'] ?? '') === 'keluar')
                                <div><span class="ujmk-status-pill keluar mt-1">Peserta keluar</span></div>
                            @endif
                        </td>
                        <td>{{ $row['program_studi'] }}</td>
                        <td class="text-nowrap">{{ $row['kelas'] }}</td>
                        <td>
                            {{ $row['mata_kuliah'] }}
                            @if (! ($row['penugasan_aktif'] ?? true))
                                <div><span class="ujmk-status-pill nonaktif mt-1">Penugasan nonaktif</span></div>
                            @endif
                        </td>
                        <td>{{ $row['dosen'] }}</td>
                        <td class="text-center">{{ $row['total_sesi_ditutup'] }}</td>
                        <td class="text-center">{{ $row['H'] }}</td>
                        <td class="text-center">{{ $row['I'] }}</td>
                        <td class="text-center">{{ $row['S'] }}</td>
                        <td class="text-center fw-semibold text-danger">{{ $row['A'] }}</td>
                        <td class="text-end text-nowrap">
                            <span class="fw-bold text-danger">{{ $row['persentase_formatted'] }}</span>
                            <div><span class="ujmk-status-pill nonaktif mt-1">Di bawah {{ number_format($ambangBatas, 0) }}%</span></div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center text-muted py-4">Tidak ada mahasiswa dengan kehadiran di bawah {{ number_format($ambangBatas, 0) }}% untuk filter yang dipilih.</td>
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
