@extends('layouts.app')

@section('title', 'Dashboard Dosen')

@section('content')
<div class="ujmk-rhead">
    <div class="ujmk-rico">
        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 4h18v12H3zM8 21h8M12 16v5"></path>
        </svg>
    </div>
    <div>
        <h1>Dashboard Dosen</h1>
        <p class="ujmk-sub">
            {{ $dosen ? $dosen->nama_gelar.' · NIDN '.($dosen->nidn ?? '-') : auth()->user()->name }}
        </p>
    </div>
</div>

<div class="ujmk-banner dosen {{ $sesiAktif ? '' : 'off' }}">
    <div>
        @if ($sesiAktif)
            <p>Sesi aktif · {{ $sesiAktif->jadwal->kelasMataKuliah->mataKuliah->nama }} ({{ $sesiAktif->jadwal->kelasMataKuliah->kelas->nama }})</p>
            <p class="ujmk-kpi-big">{{ $sesiAktif->activeDisplayCode() ?? '—' }}</p>
            <p>Pertemuan {{ $sesiAktif->pertemuan_ke }} · Berakhir {{ $sesiAktif->waktu_tutup->format('H:i') }} · {{ $sesiAktif->presensi->count() }} catatan presensi masuk</p>
        @else
            <p>Belum ada sesi presensi aktif</p>
            <p class="ujmk-kpi-big">—</p>
            <p>Buka sesi presensi untuk kelas yang Anda ampu agar mahasiswa dapat mengisi kehadiran.</p>
        @endif
    </div>
    <a href="{{ $sesiAktif ? route('dosen.sesi.show', $sesiAktif) : route('dosen.sesi.index') }}" class="ujmk-btn" style="color:#4A0B1F;{{ $sesiAktif ? 'border:0;' : 'background:#FBEFF2;' }}">
        {{ $sesiAktif ? 'Kelola sesi aktif' : 'Kelola sesi presensi' }}
    </a>
</div>

<div class="row g-3">
    <div class="col-6 col-md-4">
        <div class="ujmk-card ujmk-stat h-100">
            <p class="ujmk-sub small">Mata Kuliah</p>
            <p class="ujmk-num">{{ $stats['mata_kuliah'] }}</p>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="ujmk-card ujmk-stat h-100">
            <p class="ujmk-sub small">Kelas Diajar</p>
            <p class="ujmk-num">{{ $stats['kelas'] }}</p>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="ujmk-card ujmk-stat h-100">
            <p class="ujmk-sub small">Sesi Aktif</p>
            <p class="ujmk-num">{{ $stats['sesi_aktif'] }}</p>
        </div>
    </div>
</div>

<h2 class="h5 fw-bold mt-1">Kelas yang diajar</h2>
<div class="row g-3">
    @forelse ($penugasan as $entry)
        @php $item = $entry['model']; @endphp
        <div class="col-12 col-md-6">
            <div class="ujmk-card h-100">
                <span class="ujmk-badge {{ $entry['sesi_aktif'] ? 'live' : '' }}">
                    {{ $entry['sesi_aktif'] ? '● Sesi presensi aktif' : '○ Sesi tidak aktif' }}
                </span>
                <h2>{{ $item->mataKuliah->nama }}</h2>
                <div class="ujmk-flow">
                    <span>Kelas</span><strong>{{ $item->kelas->nama }}</strong>
                    <span>Dosen</span><strong>{{ $item->dosen->nama_lengkap }}</strong>
                    <span>Jadwal</span>
                    <strong>
                        @if ($item->jadwal->isNotEmpty())
                            {{ $item->jadwal->first()->hari }} {{ substr($item->jadwal->first()->jam_mulai, 0, 5) }} - {{ substr($item->jadwal->first()->jam_selesai, 0, 5) }}
                        @else
                            Belum dijadwalkan
                        @endif
                    </strong>
                    <span>Kehadiran kelas</span><strong>{{ $entry['ada_data'] ? $entry['persentase_formatted'] : '-' }}</strong>
                </div>
                <div class="ujmk-chips">
                    @foreach ($item->mahasiswa->take(6) as $mhs)
                        <span class="ujmk-chip">{{ $mhs->nama_lengkap }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="ujmk-card">
                <p class="ujmk-sub">Belum ada mata kuliah yang ditugaskan kepada akun ini.</p>
            </div>
        </div>
    @endforelse
</div>
@endsection
