@extends('layouts.app')

@section('title', 'Persetujuan Pengajuan Izin & Sakit')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 3h9l4 4v14H6zM9 14l2 2 4-4"></path>
            </svg>
        </div>
        <div>
            <h1>Persetujuan Izin &amp; Sakit</h1>
            <p class="ujmk-sub">Tinjau, setujui, atau tolak pengajuan izin dan sakit mahasiswa dari kelas yang Anda ampu.</p>
        </div>
    </div>
</div>

<div class="row g-3">
    @foreach ([
        ['label' => 'Menunggu Keputusan', 'val' => $ringkasan['menunggu']],
        ['label' => 'Disetujui', 'val' => $ringkasan['disetujui']],
        ['label' => 'Ditolak', 'val' => $ringkasan['ditolak']],
    ] as $kpi)
        <div class="col-4">
            <div class="ujmk-card ujmk-stat h-100">
                <p class="ujmk-sub small">{{ $kpi['label'] }}</p>
                <p class="ujmk-num">{{ $kpi['val'] }}</p>
            </div>
        </div>
    @endforeach
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('dosen.izin.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="kelas_mata_kuliah_id" class="ujmk-lbl">Mata Kuliah &amp; Kelas</label>
            <select id="kelas_mata_kuliah_id" name="kelas_mata_kuliah_id" class="ujmk-select">
                <option value="">Semua kelas saya</option>
                @foreach ($kelasList as $kmk)
                    <option value="{{ $kmk->id }}" @selected((string) $kmkFilter === (string) $kmk->id)>
                        {{ $kmk->mataKuliah?->nama }} · {{ $kmk->kelas?->nama }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="jenis" class="ujmk-lbl">Jenis</label>
            <select id="jenis" name="jenis" class="ujmk-select">
                <option value="">Semua jenis</option>
                <option value="izin" @selected($jenisFilter === 'izin')>Izin</option>
                <option value="sakit" @selected($jenisFilter === 'sakit')>Sakit</option>
            </select>
        </div>
        <div>
            <label for="status" class="ujmk-lbl">Status</label>
            <select id="status" name="status" class="ujmk-select">
                <option value="">Semua status</option>
                <option value="menunggu" @selected($statusFilter === 'menunggu')>Menunggu</option>
                <option value="disetujui" @selected($statusFilter === 'disetujui')>Disetujui</option>
                <option value="ditolak" @selected($statusFilter === 'ditolak')>Ditolak</option>
            </select>
        </div>
        <div class="ujmk-actions">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('dosen.izin.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <h2>Daftar Pengajuan Mahasiswa ({{ $pengajuanList->total() }})</h2>
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Mata Kuliah &amp; Kelas</th>
                    <th>Tanggal Sesi</th>
                    <th>Jenis</th>
                    <th>Alasan</th>
                    <th>Bukti</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengajuanList as $item)
                    @php
                        $kmk = $item->kelasMataKuliah ?? $item->sesi?->jadwal?->kelasMataKuliah;
                        $pillClass = match ($item->status) {
                            'disetujui' => 'aktif',
                            'ditolak' => 'nonaktif',
                            default => 'cuti',
                        };
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $item->mahasiswa?->nama_lengkap ?: '-' }}</strong><br>
                            <small class="ujmk-sub">NIM {{ $item->mahasiswa?->nim ?: '-' }}</small>
                        </td>
                        <td>
                            <strong>{{ $kmk?->mataKuliah?->nama ?: '-' }}</strong><br>
                            <small class="ujmk-sub">{{ $kmk?->kelas?->nama ?: '-' }}@if ($item->sesi) · Pert. {{ $item->sesi->pertemuan_ke }}@endif</small>
                        </td>
                        <td class="text-nowrap">{{ $item->sesi?->tanggal?->format('d/m/Y') ?? $item->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
                        <td><span class="ujmk-st {{ $item->target_status }}">{{ $item->jenis_label }}</span></td>
                        <td>{{ \Illuminate\Support\Str::limit($item->alasan, 60) }}</td>
                        <td class="text-nowrap">
                            @if ($item->hasEvidence())
                                <a href="{{ route('dosen.izin.bukti', $item) }}" target="_blank" rel="noopener" class="ujmk-btn ujmk-btn-sm">Lihat Bukti</a>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td><span class="ujmk-status-pill {{ $pillClass }}">{{ $item->status_label }}</span></td>
                        <td class="text-nowrap">
                            <a href="{{ route('dosen.izin.show', $item) }}" class="ujmk-btn ujmk-btn-sm {{ $item->isMenunggu() ? 'ujmk-btn-primary' : '' }}">
                                {{ $item->isMenunggu() ? 'Tinjau' : 'Detail' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada pengajuan izin atau sakit untuk kelas yang Anda ampu.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="ujmk-pagination">
        {{ $pengajuanList->links() }}
    </div>
</div>
@endsection
