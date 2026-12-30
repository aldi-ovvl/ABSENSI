@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <p class="ujmk-sub">Selamat datang,</p>
        <h1 class="fw-bold mb-1" style="font-size:30px;letter-spacing:-0.4px;">
            {{ $mahasiswa ? $mahasiswa->nama_lengkap : auth()->user()->name }}
        </h1>
        <p class="ujmk-sub">
            @if ($mahasiswa)
                NIM {{ $mahasiswa->nim }} · {{ $mahasiswa->programStudi->nama }}
            @else
                Profil mahasiswa belum terhubung.
            @endif
        </p>
    </div>
    <div class="ujmk-chips">
        <span class="ujmk-pill ok">● Mahasiswa {{ ucfirst($mahasiswa->status ?? 'Aktif') }}</span>
        @if ($mahasiswa && $mahasiswa->kelas)
            <span class="ujmk-pill">TA {{ $mahasiswa->kelas->tahun_ajaran }}</span>
            <span class="ujmk-pill">Semester {{ $mahasiswa->semester }}</span>
        @endif
    </div>
</div>

<div class="ujmk-hcard">
    <div>
        @if ($sesiAktif)
            <p class="mb-2">● Sesi presensi aktif</p>
            <h2 class="fw-bold mb-2">{{ $sesiAktif->jadwal->kelasMataKuliah->mataKuliah->nama }}</h2>
            <p class="mb-3">{{ $sesiAktif->jadwal->kelasMataKuliah->dosen->nama_lengkap }} · Pertemuan {{ $sesiAktif->pertemuan_ke }}</p>
            <a href="{{ route('mahasiswa.presensi.create') }}" class="ujmk-btn" style="background:#fff;color:#8A1538;border:0;">
                Masukkan Kode Presensi
            </a>
        @else
            <p class="mb-2">○ Tidak ada sesi presensi aktif</p>
            <h2 class="fw-bold mb-2">Pantau jadwal perkuliahan Anda</h2>
            <p class="mb-3">Dosen akan membuka sesi presensi saat perkuliahan berlangsung.</p>
            <a href="{{ route('mahasiswa.riwayat.index') }}" class="ujmk-btn" style="background:#fff;color:#8A1538;border:0;">
                Lihat Riwayat Presensi
            </a>
        @endif
    </div>
    <div class="ujmk-glass">
        <p class="small opacity-75">Persentase Kehadiran</p>
        <p class="ujmk-clock">{{ $persentaseFormatted }}</p>
        <p class="small mb-0">
            @if ($sesiAktif)
                Berakhir pukul {{ $sesiAktif->waktu_tutup->format('H:i') }}
            @elseif ($memenuhiBatas === false)
                Di bawah ambang batas 75%
            @else
                Minimal kehadiran 75%
            @endif
        </p>
    </div>
</div>

<div class="row g-3">
    @foreach ([
        ['label' => 'Hadir', 'n' => $ringkasan['H'], 'w' => $persentaseTotal ?? 0],
        ['label' => 'Izin', 'n' => $ringkasan['I'], 'w' => 0],
        ['label' => 'Sakit', 'n' => $ringkasan['S'], 'w' => 0],
        ['label' => 'Alfa', 'n' => $ringkasan['A'], 'w' => 0],
    ] as $kpi)
        <div class="col-6 col-md-3">
            <div class="ujmk-card ujmk-stat h-100">
                <p class="ujmk-sub small">{{ $kpi['label'] }}</p>
                <p class="ujmk-num">{{ $kpi['n'] }}</p>
                <div class="ujmk-track">
                    <div style="width: {{ $kpi['label'] === 'Hadir' ? $kpi['w'] : ($kpi['n'] > 0 ? 100 : 0) }}%"></div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4 align-items-start">
    <div class="col-12 col-xl-7">
        <h2 class="h5 fw-bold mb-2">Jadwal Kuliah Mingguan</h2>
        @forelse ($jadwalPerHari as $hari => $items)
            <div class="ujmk-day">
                <strong>{{ $hari }}</strong>
                <div>
                    @foreach ($items as $item)
                        <div class="ujmk-lesson">
                            <div class="d-flex justify-content-between gap-2">
                                <strong>{{ $item['mata_kuliah'] }}</strong>
                                <strong>{{ $item['jam'] }}</strong>
                            </div>
                            <small class="ujmk-sub">{{ $item['dosen'] }} · Kelas {{ $item['kelas'] }} · {{ $item['pertemuan'] }} sesi ditutup</small>
                            <div class="d-flex justify-content-between">
                                <small class="ujmk-sub">Kehadiran</small>
                                <strong class="{{ $item['memenuhi_batas'] === false ? 'text-danger' : '' }}">{{ $item['persentase_formatted'] }}</strong>
                            </div>
                            <div class="ujmk-track">
                                <div style="width: {{ $item['persentase'] ?? 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="ujmk-card">
                <p class="ujmk-sub">Belum ada jadwal perkuliahan terdaftar.</p>
            </div>
        @endforelse
    </div>

    <div class="col-12 col-xl-5">
        <section class="ujmk-card">
            <h2>Presensi Terbaru</h2>
            @forelse ($riwayatTerbaru as $rec)
                <div class="ujmk-rec">
                    <div>
                        <strong>{{ $rec->sesi->jadwal->kelasMataKuliah->mataKuliah->nama }}</strong><br>
                        <small class="ujmk-sub">
                            {{ $rec->sesi->tanggal->format('Y-m-d') }} · {{ $rec->waktu_presensi ? $rec->waktu_presensi->format('H.i') : '-' }}
                        </small>
                    </div>
                    <span class="ujmk-st {{ $rec->status }}">{{ $rec->status_label }}</span>
                </div>
            @empty
                <p class="ujmk-sub">Belum ada catatan presensi.</p>
            @endforelse
            <a href="{{ route('mahasiswa.riwayat.index') }}" class="ujmk-btn">Lihat semua riwayat</a>
        </section>
    </div>
</div>
@endsection
