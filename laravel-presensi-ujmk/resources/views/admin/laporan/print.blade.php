@extends('layouts.app')

@section('title', 'Cetak Laporan Presensi Admin')

@section('content')
<div class="ujmk-toolbar ujmk-no-print">
    <div>
        <h1 class="h4 fw-bold mb-1">Pratinjau Cetak — Laporan Presensi Seluruh Kelas</h1>
        <p class="ujmk-sub small mb-0">Gunakan dialog cetak browser dengan ukuran kertas A4.</p>
    </div>
    <div class="ujmk-actions">
        <button type="button" onclick="window.print()" class="ujmk-btn ujmk-btn-primary">Cetak Sekarang</button>
        <a href="{{ route('admin.laporan.csv', request()->query()) }}" class="ujmk-btn">Unduh CSV</a>
        <a href="{{ route('admin.laporan.index', request()->query()) }}" class="ujmk-btn">← Kembali</a>
    </div>
</div>

<div class="ujmk-print-sheet">
    <div class="ujmk-print-header">
        <div>
            <h1 class="h4 fw-bold mb-1" style="color:#8A1538;">PRESENSI UJMK — Laporan Presensi Seluruh Kelas</h1>
            <p class="ujmk-sub small mb-0">Laporan resmi kehadiran mahasiswa berdasarkan sesi perkuliahan berstatus ditutup (ambang batas minimal 75%).</p>
        </div>
        <div class="text-end small">
            <strong>Tanggal Cetak</strong><br>
            <span>{{ $printedAt->format('d/m/Y H:i') }}</span>
        </div>
    </div>

    <div class="ujmk-print-meta">
        <div><small>Program Studi</small><strong>{{ $selectedProdi?->nama ?: 'Semua Program Studi' }}</strong></div>
        <div><small>Kelas</small><strong>{{ $selectedKelas?->nama ?: 'Semua Kelas' }}</strong></div>
        <div><small>Mata Kuliah</small><strong>{{ $selectedMk?->nama ?: 'Semua Mata Kuliah' }}</strong></div>
        <div><small>Dosen Pengampu</small><strong>{{ $selectedDosen?->nama_gelar ?: 'Semua Dosen' }}</strong></div>
        <div>
            <small>Rentang Tanggal</small>
            <strong>
                @if (! empty($filters['dari_tanggal']) || ! empty($filters['sampai_tanggal']))
                    {{ $filters['dari_tanggal'] ?? 'Awal' }} s.d. {{ $filters['sampai_tanggal'] ?? 'Sekarang' }}
                @else
                    Seluruh Periode
                @endif
            </strong>
        </div>
        <div><small>Jumlah Sesi Ditutup</small><strong>{{ $totalSesiUnik }} sesi</strong></div>
    </div>

    <div class="table-responsive">
        <table class="ujmk-print-table">
            <thead>
                <tr>
                    <th style="width:32px;" class="text-center">No</th>
                    <th>Program Studi</th>
                    <th>Kelas</th>
                    <th>Mata Kuliah</th>
                    <th>Dosen</th>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th class="text-center">H</th>
                    <th class="text-center">I</th>
                    <th class="text-center">S</th>
                    <th class="text-center">A</th>
                    <th class="text-center">Wajib</th>
                    <th class="text-end">%</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $idx => $row)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $row['program_studi'] }}</td>
                        <td>{{ $row['kelas'] }}</td>
                        <td>
                            {{ $row['mata_kuliah'] }}
                            @if (! ($row['penugasan_aktif'] ?? true))
                                <div class="small text-danger fw-semibold">(Penugasan nonaktif)</div>
                            @endif
                        </td>
                        <td>{{ $row['dosen'] }}</td>
                        <td>{{ $row['nim'] }}</td>
                        <td>
                            {{ $row['nama'] }}
                            @if (($row['status_peserta'] ?? '') === 'keluar')
                                <div class="small text-danger fw-semibold">(Peserta keluar)</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $row['H'] }}</td>
                        <td class="text-center">{{ $row['I'] }}</td>
                        <td class="text-center">{{ $row['S'] }}</td>
                        <td class="text-center">{{ $row['A'] }}</td>
                        <td class="text-center">{{ $row['total_sesi_ditutup'] }}</td>
                        <td class="text-end fw-bold">{{ $row['persentase_formatted'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="text-center py-3">Belum ada data laporan untuk filter yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="7" class="text-end">Ringkasan Total</th>
                        <th class="text-center">{{ $summary['H'] }}</th>
                        <th class="text-center">{{ $summary['I'] }}</th>
                        <th class="text-center">{{ $summary['S'] }}</th>
                        <th class="text-center">{{ $summary['A'] }}</th>
                        <th class="text-center">{{ $summary['total_sesi_ditutup'] }}</th>
                        <th class="text-end">{{ $summary['persentase_formatted'] }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
