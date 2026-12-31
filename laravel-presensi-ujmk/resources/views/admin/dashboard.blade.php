@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="ujmk-rhead">
    <div class="ujmk-rico">
        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 11l9-8 9 8v10h-6v-6H9v6H3z"></path>
        </svg>
    </div>
    <div>
        <h1>Dashboard Admin</h1>
        <p class="ujmk-sub">Ringkasan data akademik dan monitoring seluruh program studi (Tahap 2: Data Master Aktif).</p>
    </div>
</div>

<div class="ujmk-banner">
    <div>
        <p>Rata-rata kehadiran seluruh kelas</p>
        <p class="ujmk-kpi-big">{{ $rataKehadiranFormatted }}</p>
        <p>
            {{ $stats['akun'] }} akun pengguna terdaftar · {{ $stats['prodi'] }} program studi
            @if ($rataMemenuhiBatas === false)
                · Di bawah ambang batas 75%
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.jadwal.index') }}" class="ujmk-btn" style="border:0;color:#4A0B1F;">Kelola Jadwal</a>
        <a href="{{ route('admin.modul', 'laporan') }}" class="ujmk-btn" style="background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.4);color:#fff;">Laporan &amp; EWS</a>
    </div>
</div>

<div class="row g-3">
    @foreach ([
        ['label' => 'Mahasiswa', 'value' => $stats['mahasiswa'], 'route' => route('admin.mahasiswa.index')],
        ['label' => 'Dosen', 'value' => $stats['dosen'], 'route' => route('admin.dosen.index')],
        ['label' => 'Program Studi', 'value' => $stats['prodi'], 'route' => route('admin.program-studi.index')],
        ['label' => 'Mata Kuliah', 'value' => $stats['mata_kuliah'], 'route' => route('admin.mata-kuliah.index')],
        ['label' => 'Kelas', 'value' => $stats['kelas'], 'route' => route('admin.kelas.index')],
    ] as $card)
        <div class="col-6 col-md-4 col-xl">
            <a href="{{ $card['route'] }}" class="ujmk-stat-link h-100">
                <div class="ujmk-card ujmk-stat h-100">
                    <p class="ujmk-sub small">{{ $card['label'] }}</p>
                    <p class="ujmk-num">{{ $card['value'] }}</p>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="ujmk-card">
    <h2>Monitoring Program Studi</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr class="text-muted small">
                    <th>Kode</th>
                    <th>Program Studi</th>
                    <th>Jenjang</th>
                    <th>Jumlah Kelas</th>
                    <th>Jumlah Mahasiswa</th>
                    <th>Mata Kuliah</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($programStudiList as $prodi)
                    <tr>
                        <td class="fw-semibold">{{ $prodi->kode }}</td>
                        <td>{{ $prodi->nama }}</td>
                        <td>{{ $prodi->jenjang }}</td>
                        <td>{{ $prodi->kelas_count }}</td>
                        <td>{{ $prodi->mahasiswa_count }}</td>
                        <td>{{ $prodi->mata_kuliah_count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-muted">Belum ada data program studi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<h2 class="h5 fw-bold mt-1">Hubungan kelas, dosen, dan mahasiswa</h2>
<div class="row g-3">
    @forelse ($penugasanList as $entry)
        @php $item = $entry['model']; @endphp
        <div class="col-12 col-md-6 col-xl-4">
            <div class="ujmk-card h-100">
                <span class="ujmk-badge {{ $entry['sesi_aktif'] ? 'live' : '' }}">
                    {{ $entry['sesi_aktif'] ? '● Sesi presensi aktif' : '○ Sesi tidak aktif' }}
                </span>
                <h2>{{ $item->mataKuliah->nama }}</h2>
                <div class="ujmk-flow">
                    <span>Kelas</span><strong>{{ $item->kelas->nama }} ({{ $item->kelas->programStudi->kode }})</strong>
                    <span>Dosen</span><strong>{{ $item->dosen->nama_lengkap }}</strong>
                    <span>Jadwal</span>
                    <strong>
                        @if ($item->jadwal->isNotEmpty())
                            {{ $item->jadwal->first()->hari }} {{ substr($item->jadwal->first()->jam_mulai, 0, 5) }}
                        @else
                            Belum dijadwalkan
                        @endif
                    </strong>
                    <span>Kehadiran</span><strong class="{{ $entry['memenuhi_batas'] === false ? 'text-danger' : '' }}">{{ $entry['ada_data'] ? $entry['persentase_formatted'] : '-' }}</strong>
                </div>
                <div class="ujmk-chips">
                    @foreach ($item->mahasiswa->take(5) as $mhs)
                        <span class="ujmk-chip">{{ $mhs->nama_lengkap }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="ujmk-card">
                <p class="ujmk-sub">Belum ada penugasan kelas dan mata kuliah.</p>
            </div>
        </div>
    @endforelse
</div>

@if ($penugasanList->isNotEmpty())
    <div class="ujmk-card">
        <h2>Kehadiran per mata kuliah</h2>
        @foreach ($penugasanList as $entry)
            @php $item = $entry['model']; @endphp
            <div>
                <div class="d-flex justify-content-between mb-1">
                    <span>{{ $item->mataKuliah->nama }} · {{ $item->kelas->nama }}</span>
                    <strong class="{{ $entry['memenuhi_batas'] === false ? 'text-danger' : '' }}">{{ $entry['ada_data'] ? $entry['persentase_formatted'] : '-' }}</strong>
                </div>
                <div class="ujmk-track">
                    <div style="width: {{ $entry['persentase'] ?? 0 }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
