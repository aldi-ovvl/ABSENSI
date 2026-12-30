@extends('layouts.app')

@section('title', 'Manajemen Sesi Presensi')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 3"></path>
            </svg>
        </div>
        <div>
            <h1>Sesi Presensi</h1>
            <p class="ujmk-sub">Buka, pantau, perpanjang, tutup sesi, dan lakukan koreksi status kehadiran kelas yang Anda ampu.</p>
        </div>
    </div>
    <a href="{{ route('dosen.sesi.create') }}" class="ujmk-btn ujmk-btn-primary">+ Buka Sesi Baru</a>
</div>

@if ($sesiAktif->isNotEmpty())
    <div class="row g-3">
        @foreach ($sesiAktif as $aktif)
            <div class="col-12 col-xl-6">
                <div class="ujmk-banner dosen h-100">
                    <div>
                        <p class="small opacity-75">● Sesi sedang dibuka · {{ $aktif->jadwal?->kelasMataKuliah?->kelas?->nama }}</p>
                        <h2 class="h5 fw-bold mt-1">{{ $aktif->jadwal?->kelasMataKuliah?->mataKuliah?->nama }}</h2>
                        <p class="ujmk-kpi-big my-1">{{ $aktif->activeDisplayCode() ?? '—' }}</p>
                        <p class="small mb-0">
                            Pertemuan {{ $aktif->pertemuan_ke }} · Berakhir {{ $aktif->waktu_tutup?->format('d/m/Y H:i') }} · {{ $aktif->presensi->count() }} catatan masuk
                        </p>
                    </div>
                    <a href="{{ route('dosen.sesi.show', $aktif) }}" class="ujmk-btn" style="color:#4A0B1F;border:0;">Kelola Sesi</a>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="ujmk-banner off">
        <div>
            <p class="fw-bold">Belum ada sesi presensi aktif saat ini.</p>
            <p class="ujmk-sub small mb-0">Klik tombol <strong>Buka Sesi Baru</strong> untuk membuat kode acak aman bagi mahasiswa di kelas.</p>
        </div>
        <a href="{{ route('dosen.sesi.create') }}" class="ujmk-btn">Buka Sesi Sekarang</a>
    </div>
@endif

<div class="ujmk-card">
    <form method="GET" action="{{ route('dosen.sesi.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="jadwal_id" class="ujmk-lbl">Jadwal / Mata Kuliah</label>
            <select id="jadwal_id" name="jadwal_id" class="ujmk-select">
                <option value="">Semua jadwal saya</option>
                @foreach ($jadwalList as $j)
                    <option value="{{ $j->id }}" @selected((string) $jadwalFilter === (string) $j->id)>
                        {{ $j->kelasMataKuliah?->kelas?->nama }} · {{ $j->kelasMataKuliah?->mataKuliah?->nama }} ({{ $j->hari }} {{ substr($j->jam_mulai, 0, 5) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="ujmk-lbl">Status Sesi</label>
            <select id="status" name="status" class="ujmk-select">
                <option value="">Semua status</option>
                <option value="dibuka" @selected($statusFilter === 'dibuka')>Dibuka</option>
                <option value="ditutup" @selected($statusFilter === 'ditutup')>Ditutup</option>
                <option value="terjadwal" @selected($statusFilter === 'terjadwal')>Terjadwal</option>
                <option value="dibatalkan" @selected($statusFilter === 'dibatalkan')>Dibatalkan</option>
            </select>
        </div>
        <div class="ujmk-actions">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('dosen.sesi.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <h2>Daftar Sesi Perkuliahan</h2>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Mata Kuliah &amp; Kelas</th>
                    <th>Pertemuan</th>
                    <th>Waktu Sesi</th>
                    <th>Status</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sesiList as $sesi)
                    @php
                        $isLive = $sesi->isOpen();
                        $statusClass = match ($sesi->status) {
                            'dibuka' => $isLive ? 'aktif' : 'cuti',
                            'ditutup' => 'lulus',
                            'dibatalkan' => 'nonaktif',
                            default => 'mengulang',
                        };
                    @endphp
                    <tr>
                        <td class="text-nowrap">{{ $sesi->tanggal?->format('d/m/Y') }}</td>
                        <td>
                            <strong>{{ $sesi->jadwal?->kelasMataKuliah?->mataKuliah?->nama }}</strong><br>
                            <small class="ujmk-sub">{{ $sesi->jadwal?->kelasMataKuliah?->kelas?->nama }}</small>
                        </td>
                        <td>Ke-{{ $sesi->pertemuan_ke }}</td>
                        <td class="text-nowrap">
                            {{ $sesi->waktu_buka?->format('H:i') }}–{{ $sesi->waktu_tutup?->format('H:i') }}
                            @if ($sesi->ditutup_otomatis)
                                <br><small class="ujmk-sub">Otomatis</small>
                            @endif
                        </td>
                        <td>
                            <span class="ujmk-status-pill {{ $statusClass }}">{{ ucfirst($sesi->status) }}</span>
                        </td>
                        <td>{{ $sesi->presensi_count }} mahasiswa</td>
                        <td>
                            <a href="{{ route('dosen.sesi.show', $sesi) }}" class="ujmk-btn ujmk-btn-sm">
                                {{ $isLive ? 'Kelola' : 'Detail / Koreksi' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada sesi presensi yang tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="ujmk-pagination">
        {{ $sesiList->links() }}
    </div>
</div>
@endsection
