<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\KelasMataKuliah;
use App\Models\PesertaKelas;
use App\Models\Presensi;
use App\Models\PresensiKoreksiLog;
use App\Models\SesiPresensi;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceReportService
{
    public function __construct(
        private readonly AttendanceCalculationService $calculator
    ) {}

    /**
     * Membangun daftar kehadiran peserta wajib untuk satu sesi presensi dengan pencarian, filter status, dan pagination.
     *
     * @param  array{q?: string, status?: string}  $filters
     * @return array{
     *     rows: LengthAwarePaginator,
     *     ringkasan: array{H: int, I: int, S: int, A: int, belum: int, total_peserta: int}
     * }
     */
    public function buildSessionAttendance(
        SesiPresensi $sesi,
        array $filters,
        Request $request,
        int $perPage = 15
    ): array {
        $kmk = $sesi->jadwal?->kelasMataKuliah;
        $kmkId = $kmk?->id;

        $presensiMap = Presensi::query()
            ->with(['mahasiswa', 'pengoreksi'])
            ->where('sesi_presensi_id', $sesi->id)
            ->get()
            ->keyBy('mahasiswa_id');

        $latestKoreksiMap = PresensiKoreksiLog::query()
            ->with('pengoreksi:id,name')
            ->where('sesi_presensi_id', $sesi->id)
            ->orderByDesc('dikoreksi_pada')
            ->orderByDesc('id')
            ->get()
            ->groupBy('mahasiswa_id')
            ->map(fn (Collection $group) => $group->first());

        $allRows = collect();
        $ringkasan = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0, 'belum' => 0, 'total_peserta' => 0];

        if ($kmkId) {
            $pesertaList = PesertaKelas::query()
                ->with('mahasiswa')
                ->where('kelas_mata_kuliah_id', $kmkId)
                ->get()
                ->sortBy(fn (PesertaKelas $p) => $p->mahasiswa?->nim ?? '', SORT_NATURAL | SORT_FLAG_CASE);

            $isClosed = $sesi->status === 'ditutup';

            foreach ($pesertaList as $peserta) {
                $record = $presensiMap->get($peserta->mahasiswa_id);
                $eligible = in_array($peserta->status, ['aktif', 'mengulang'], true)
                    && $peserta->isEligibleForSession($sesi);

                if (! $eligible && ! $record) {
                    continue;
                }

                $statusKode = $record?->status ?? ($isClosed ? 'A' : null);
                $statusLabel = match ($statusKode) {
                    'H' => 'Hadir',
                    'I' => 'Izin',
                    'S' => 'Sakit',
                    'A' => 'Alfa',
                    default => 'Belum presensi',
                };

                if ($statusKode !== null && isset($ringkasan[$statusKode])) {
                    $ringkasan[$statusKode]++;
                } else {
                    $ringkasan['belum']++;
                }
                $ringkasan['total_peserta']++;

                $koreksi = $latestKoreksiMap->get($peserta->mahasiswa_id);
                $keteranganKoreksi = null;
                if ($koreksi) {
                    $keteranganKoreksi = trim(sprintf(
                        '%s → %s (%s%s)',
                        $koreksi->status_sebelum ?? '—',
                        $koreksi->status_sesudah,
                        $koreksi->alasan,
                        $koreksi->pengoreksi ? ' · '.$koreksi->pengoreksi->name : ''
                    ));
                } elseif ($record?->dikoreksi_pada && $record->catatan) {
                    $keteranganKoreksi = $record->catatan;
                } elseif ($record?->catatan) {
                    $keteranganKoreksi = $record->catatan;
                }

                $allRows->push([
                    'mahasiswa' => $peserta->mahasiswa,
                    'nim' => (string) ($peserta->mahasiswa?->nim ?? ''),
                    'nama' => (string) ($peserta->mahasiswa?->nama_lengkap ?? ''),
                    'status_peserta' => (string) $peserta->status,
                    'penugasan_aktif' => (bool) ($kmk?->is_active ?? true),
                    'mata_kuliah' => (string) ($kmk?->mataKuliah?->nama ?? '-'),
                    'kelas' => (string) ($kmk?->kelas?->nama ?? '-'),
                    'status' => $statusKode,
                    'status_label' => $statusLabel,
                    'presensi' => $record,
                    'waktu_presensi' => $record?->waktu_presensi,
                    'koreksi' => $koreksi,
                    'keterangan_koreksi' => $keteranganKoreksi,
                ]);
            }
        }

        $search = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $statusFilter = (string) ($filters['status'] ?? '');

        $filtered = $allRows->filter(function (array $row) use ($search, $statusFilter): bool {
            if ($search !== '') {
                $haystack = mb_strtolower($row['nim'].' '.$row['nama']);
                if (! str_contains($haystack, $search)) {
                    return false;
                }
            }

            if ($statusFilter === 'belum') {
                return $row['status'] === null;
            }

            if (in_array($statusFilter, ['H', 'I', 'S', 'A'], true)) {
                return $row['status'] === $statusFilter;
            }

            return true;
        })->values();

        return [
            'rows' => $this->paginateCollection($filtered, $perPage, $request),
            'ringkasan' => $ringkasan,
        ];
    }

    /**
     * Membangun baris rekap kehadiran lintas kelas (Admin) atau kelas yang diampu (Dosen) tanpa N+1.
     *
     * @param  array{
     *     program_studi_id?: int|string|null,
     *     kelas_id?: int|string|null,
     *     mata_kuliah_id?: int|string|null,
     *     dosen_id?: int|string|null,
     *     dari_tanggal?: string|null,
     *     sampai_tanggal?: string|null,
     *     q?: string|null
     * }  $filters
     * @return array{
     *     rows: Collection<int, array<string, mixed>>,
     *     summary: array<string, mixed>,
     *     total_sesi_unik: int
     * }
     */
    public function buildRecap(array $filters, ?Dosen $scopedDosen = null): array
    {
        $prodiId = $scopedDosen === null && ! empty($filters['program_studi_id']) ? (int) $filters['program_studi_id'] : null;
        $kelasId = ! empty($filters['kelas_id']) ? (int) $filters['kelas_id'] : null;
        $mataKuliahId = ! empty($filters['mata_kuliah_id']) ? (int) $filters['mata_kuliah_id'] : null;
        $dosenId = $scopedDosen !== null
            ? (int) $scopedDosen->id
            : (! empty($filters['dosen_id']) ? (int) $filters['dosen_id'] : null);
        $dariTanggal = ! empty($filters['dari_tanggal']) ? (string) $filters['dari_tanggal'] : null;
        $sampaiTanggal = ! empty($filters['sampai_tanggal']) ? (string) $filters['sampai_tanggal'] : null;
        $search = mb_strtolower(trim((string) ($filters['q'] ?? '')));

        $kmkList = KelasMataKuliah::query()
            ->with(['kelas.programStudi', 'mataKuliah', 'dosen'])
            ->when($dosenId !== null, fn ($q) => $q->where('dosen_id', $dosenId))
            ->when($kelasId !== null, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($mataKuliahId !== null, fn ($q) => $q->where('mata_kuliah_id', $mataKuliahId))
            ->when($prodiId !== null, function ($query) use ($prodiId) {
                $query->whereHas('kelas', fn ($q) => $q->where('program_studi_id', $prodiId));
            })
            ->orderBy('kelas_id')
            ->orderBy('mata_kuliah_id')
            ->get();

        if ($kmkList->isEmpty()) {
            return [
                'rows' => collect(),
                'summary' => $this->calculator->summarizeResults([]),
                'total_sesi_unik' => 0,
            ];
        }

        $kmkIds = $kmkList->pluck('id')->all();

        $pesertaByKmk = PesertaKelas::query()
            ->with(['mahasiswa.programStudi', 'mahasiswa.kelas'])
            ->whereIn('kelas_mata_kuliah_id', $kmkIds)
            ->get()
            ->groupBy('kelas_mata_kuliah_id');

        $closedSessions = SesiPresensi::query()
            ->with('jadwal:id,kelas_mata_kuliah_id')
            ->where('status', 'ditutup')
            ->whereHas('jadwal', fn ($q) => $q->whereIn('kelas_mata_kuliah_id', $kmkIds))
            ->when($dariTanggal !== null, fn ($q) => $q->whereDate('tanggal', '>=', $dariTanggal))
            ->when($sampaiTanggal !== null, fn ($q) => $q->whereDate('tanggal', '<=', $sampaiTanggal))
            ->orderBy('tanggal')
            ->orderBy('waktu_buka')
            ->get();

        $sessionsByKmk = $closedSessions->groupBy(fn (SesiPresensi $s) => $s->jadwal?->kelas_mata_kuliah_id);

        $presensiBySesi = collect();
        if ($closedSessions->isNotEmpty()) {
            $presensiBySesi = Presensi::query()
                ->whereIn('sesi_presensi_id', $closedSessions->pluck('id')->all())
                ->get()
                ->groupBy('sesi_presensi_id')
                ->map(fn (Collection $group) => $group->keyBy('mahasiswa_id'));
        }

        $rows = collect();

        foreach ($kmkList as $kmk) {
            $pesertaList = ($pesertaByKmk->get($kmk->id) ?? collect())
                ->sortBy(fn (PesertaKelas $p) => $p->mahasiswa?->nim ?? '', SORT_NATURAL | SORT_FLAG_CASE);
            $kmkSessions = $sessionsByKmk->get($kmk->id) ?? collect();

            // Penugasan nonaktif tetap ditampilkan bila memiliki riwayat sesi ditutup pada rentang laporan.
            if (! $kmk->is_active && $kmkSessions->isEmpty()) {
                continue;
            }

            foreach ($pesertaList as $peserta) {
                $mhs = $peserta->mahasiswa;
                if (! $mhs) {
                    continue;
                }

                if ($search !== '') {
                    $haystack = mb_strtolower($mhs->nim.' '.$mhs->nama_lengkap);
                    if (! str_contains($haystack, $search)) {
                        continue;
                    }
                }

                $stat = $this->calculator->calculateFromLoadedData($peserta, $kmkSessions, $presensiBySesi);

                // Jika peserta sudah keluar dan tidak memiliki riwayat kewajiban pada rentang ini, lewati.
                if ($peserta->status === 'keluar' && $stat['total_sesi_ditutup'] === 0) {
                    continue;
                }

                $keteranganParts = [];
                if ($peserta->status === 'keluar') {
                    $keteranganParts[] = 'Peserta keluar';
                }
                if (! $kmk->is_active) {
                    $keteranganParts[] = 'Penugasan nonaktif';
                }

                $rows->push([
                    'program_studi' => (string) ($kmk->kelas?->programStudi?->nama ?? $mhs->programStudi?->nama ?? '-'),
                    'program_studi_kode' => (string) ($kmk->kelas?->programStudi?->kode ?? ''),
                    'kelas' => (string) ($kmk->kelas?->nama ?? '-'),
                    'mata_kuliah' => (string) ($kmk->mataKuliah?->nama ?? '-'),
                    'mata_kuliah_kode' => (string) ($kmk->mataKuliah?->kode ?? ''),
                    'dosen' => (string) ($kmk->dosen?->nama_gelar ?? '-'),
                    'mahasiswa_id' => $mhs->id,
                    'nim' => (string) $mhs->nim,
                    'nama' => (string) $mhs->nama_lengkap,
                    'status_peserta' => (string) $peserta->status,
                    'penugasan_aktif' => (bool) $kmk->is_active,
                    'status_keterangan' => $keteranganParts !== [] ? implode(', ', $keteranganParts) : 'Aktif',
                    'stat' => $stat,
                    'H' => $stat['H'],
                    'I' => $stat['I'],
                    'S' => $stat['S'],
                    'A' => $stat['A'],
                    'total_sesi_ditutup' => $stat['total_sesi_ditutup'],
                    'persentase' => $stat['persentase'],
                    'persentase_formatted' => $stat['persentase_formatted'],
                    'memenuhi_batas' => $stat['memenuhi_batas'],
                ]);
            }
        }

        $sorted = $rows->sortBy(fn (array $r) => sprintf(
            '%s|%s|%s|%s',
            $r['program_studi'],
            $r['kelas'],
            $r['mata_kuliah'],
            $r['nim']
        ), SORT_NATURAL | SORT_FLAG_CASE)->values();

        return [
            'rows' => $sorted,
            'summary' => $this->calculator->summarizeResults($sorted->pluck('stat')),
            'total_sesi_unik' => $closedSessions->count(),
        ];
    }

    /**
     * Membangun daftar Early Warning System (EWS) untuk mahasiswa dengan persentase kehadiran
     * di bawah ambang batas resmi (75%) berdasarkan sesi wajib berstatus ditutup.
     *
     * @param  array{
     *     program_studi_id?: int|string|null,
     *     kelas_id?: int|string|null
     * }  $filters
     * @return array{
     *     rows: Collection<int, array<string, mixed>>,
     *     summary: array<string, mixed>,
     *     total_sesi_unik: int,
     *     total_kasus: int,
     *     total_mahasiswa: int,
     *     ambang_batas: float
     * }
     */
    public function buildEws(array $filters = []): array
    {
        $recap = $this->buildRecap([
            'program_studi_id' => $filters['program_studi_id'] ?? null,
            'kelas_id' => $filters['kelas_id'] ?? null,
        ], null);

        $threshold = AttendanceCalculationService::THRESHOLD_PERSEN;

        $ewsRows = $recap['rows']
            ->filter(fn (array $row): bool => $row['total_sesi_ditutup'] > 0
                && $row['persentase'] !== null
                && $row['persentase'] < $threshold)
            ->sort(function (array $a, array $b): int {
                $cmp = $a['persentase'] <=> $b['persentase'];
                if ($cmp !== 0) {
                    return $cmp;
                }

                foreach (['program_studi', 'kelas', 'mata_kuliah', 'nim'] as $field) {
                    $cmp = strnatcasecmp((string) $a[$field], (string) $b[$field]);
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                }

                return 0;
            })
            ->values();

        return [
            'rows' => $ewsRows,
            'summary' => $this->calculator->summarizeResults($ewsRows->pluck('stat')),
            'total_sesi_unik' => $recap['total_sesi_unik'],
            'total_kasus' => $ewsRows->count(),
            'total_mahasiswa' => $ewsRows->pluck('mahasiswa_id')->unique()->count(),
            'ambang_batas' => $threshold,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     */
    public function paginateCollection(Collection $items, int $perPage, Request $request): LengthAwarePaginator
    {
        $page = max(1, (int) $request->query('page', 1));
        $slice = $items->forPage($page, $perPage)->values();

        return (new LengthAwarePaginator(
            $slice,
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        ));
    }

    /**
     * Sanitasi sel CSV untuk mencegah CSV Formula Injection (Excel / Calc / Google Sheets).
     * Nilai numerik (int/float) dibiarkan tetap sebagai angka.
     */
    public function sanitizeCsvCell(mixed $value): string|int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        // Lindungi nilai teks yang diawali =, +, -, atau @ (termasuk bila didahului spasi/karakter kontrol)
        if (preg_match('/^[\s\x00-\x1f]*[=+\-@]/', $str) === 1) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function streamCsvResponse(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($filename)) ?: 'laporan-presensi.csv';
        if (! str_ends_with(strtolower($safeFilename), '.csv')) {
            $safeFilename .= '.csv';
        }

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $headers), ';', '"', '\\');

            foreach ($rows as $row) {
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row), ';', '"', '\\');
            }

            fclose($handle);
        }, $safeFilename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
