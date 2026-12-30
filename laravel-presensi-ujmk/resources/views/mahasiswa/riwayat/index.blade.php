@extends('layouts.app')

@section('title', 'Riwayat Presensi')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 12a8 8 0 108-8 8 8 0 00-6 3M5 3v5h5M12 8v4l3 2"></path>
            </svg>
        </div>
        <div>
            <h1>Riwayat Presensi</h1>
            <p class="ujmk-sub">{{ $mahasiswa->nama_lengkap }} · NIM {{ $mahasiswa->nim }}</p>
        </div>
    </div>
    <a href="{{ route('mahasiswa.presensi.create') }}" class="ujmk-btn ujmk-btn-primary">Input Kode Presensi</a>
</div>

<div class="ujmk-hcard">
    <div>
        <p class="mb-1 opacity-75">Persentase Kehadiran Keseluruhan</p>
        <p class="ujmk-clock mb-2">{{ $ringkasan['persentase_formatted'] }}</p>
        <p class="small mb-0">
            Rumus resmi: <strong>Hadir (H) ÷ Total Sesi Ditutup × 100%</strong>. Status Izin, Sakit, dan Alfa tidak dihitung sebagai hadir.
            @if ($ringkasan['memenuhi_batas'] === false)
                <br><strong>Perhatian: Kehadiran Anda di bawah ambang batas 75%.</strong>
            @elseif ($ringkasan['memenuhi_batas'] === true)
                <br>Kehadiran Anda memenuhi ambang batas minimal 75%.
            @else
                <br>Belum ada sesi ditutup yang menjadi kewajiban Anda.
            @endif
        </p>
    </div>
    <div class="ujmk-glass">
        <div class="row g-2 text-center">
            <div class="col-6"><small class="opacity-75">Hadir (H)</small><div class="fs-3 fw-bold">{{ $ringkasan['H'] }}</div></div>
            <div class="col-6"><small class="opacity-75">Izin (I)</small><div class="fs-3 fw-bold">{{ $ringkasan['I'] }}</div></div>
            <div class="col-6"><small class="opacity-75">Sakit (S)</small><div class="fs-3 fw-bold">{{ $ringkasan['S'] }}</div></div>
            <div class="col-6"><small class="opacity-75">Alfa (A)</small><div class="fs-3 fw-bold">{{ $ringkasan['A'] }}</div></div>
        </div>
    </div>
</div>

@if ($rekapPerKelas->isNotEmpty())
    <div class="ujmk-card">
        <h2>Persentase per Mata Kuliah</h2>
        <div class="row g-3">
            @foreach ($rekapPerKelas as $entry)
                @php $st = $entry['stat']; @endphp
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="p-3 rounded-4 border h-100" style="border-color:#F0CDD7!important;background:#FFFAFB;">
                        <strong class="d-block">{{ $entry['kmk']->mataKuliah?->nama }}</strong>
                        <small class="ujmk-sub">{{ $entry['kmk']->kelas?->nama }} · {{ $entry['kmk']->dosen?->nama_lengkap }}</small>
                        <div class="d-flex justify-content-between align-items-baseline mt-2">
                            <span class="small ujmk-sub">{{ $st['H'] }} / {{ $st['total_sesi_ditutup'] }} sesi ditutup</span>
                            <strong class="{{ $st['memenuhi_batas'] === false ? 'text-danger' : '' }}">{{ $st['persentase_formatted'] }}</strong>
                        </div>
                        <div class="ujmk-track mt-1">
                            <div style="width: {{ $st['persentase'] ?? 0 }}%"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="ujmk-card">
    <form method="GET" action="{{ route('mahasiswa.riwayat.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="mata_kuliah_id" class="ujmk-lbl">Mata Kuliah</label>
            <select id="mata_kuliah_id" name="mata_kuliah_id" class="ujmk-select">
                <option value="">Semua mata kuliah</option>
                @foreach ($mataKuliahList as $mk)
                    <option value="{{ $mk->id }}" @selected((string) $mataKuliahId === (string) $mk->id)>{{ $mk->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="ujmk-lbl">Status</label>
            <select id="status" name="status" class="ujmk-select">
                <option value="">Semua status</option>
                <option value="H" @selected($status === 'H')>Hadir (H)</option>
                <option value="I" @selected($status === 'I')>Izin (I)</option>
                <option value="S" @selected($status === 'S')>Sakit (S)</option>
                <option value="A" @selected($status === 'A')>Alfa (A)</option>
            </select>
        </div>
        <div>
            <label for="dari_tanggal" class="ujmk-lbl">Dari Tanggal</label>
            <input id="dari_tanggal" type="date" name="dari_tanggal" value="{{ $dariTanggal }}" class="ujmk-input">
        </div>
        <div>
            <label for="sampai_tanggal" class="ujmk-lbl">Sampai Tanggal</label>
            <input id="sampai_tanggal" type="date" name="sampai_tanggal" value="{{ $sampaiTanggal }}" class="ujmk-input">
        </div>
        <div>
            <label for="q" class="ujmk-lbl">Pencarian</label>
            <input id="q" type="text" name="q" value="{{ $search }}" class="ujmk-input" placeholder="Matkul, dosen, kelas, catatan...">
        </div>
        <div class="ujmk-actions">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Terapkan</button>
            <a href="{{ route('mahasiswa.riwayat.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <h2>Daftar Riwayat Presensi Saya</h2>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Tanggal Sesi</th>
                    <th>Mata Kuliah</th>
                    <th>Dosen</th>
                    <th>Kelas</th>
                    <th>Jam Mulai</th>
                    <th>Jam Selesai</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($riwayat as $rec)
                    <tr>
                        <td class="text-nowrap">{{ $rec->sesi?->tanggal?->format('d/m/Y') ?: '-' }}</td>
                        <td><strong>{{ $rec->sesi?->jadwal?->kelasMataKuliah?->mataKuliah?->nama ?: '-' }}</strong></td>
                        <td>{{ $rec->sesi?->jadwal?->kelasMataKuliah?->dosen?->nama_lengkap ?: '-' }}</td>
                        <td class="text-nowrap">{{ $rec->sesi?->jadwal?->kelasMataKuliah?->kelas?->nama ?: '-' }}</td>
                        <td class="text-nowrap">{{ $rec->sesi?->waktu_buka?->format('H:i') ?: '-' }}</td>
                        <td class="text-nowrap">{{ $rec->sesi?->waktu_tutup?->format('H:i') ?: '-' }}</td>
                        <td><span class="ujmk-st {{ $rec->status }}">{{ $rec->status_label }}</span></td>
                        <td class="small">{{ $rec->catatan ?: ucfirst((string) $rec->metode) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada catatan riwayat presensi yang sesuai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="ujmk-pagination">
        {{ $riwayat->links() }}
    </div>
</div>
@endsection
