<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dosen\RekapFilterRequest;
use App\Models\Dosen;
use App\Models\KelasMataKuliah;
use App\Services\AttendanceReportService;
use App\Services\SesiPresensiService;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapPresensiController extends Controller
{
    public function index(
        RekapFilterRequest $request,
        SesiPresensiService $sesiService,
        AttendanceReportService $reportService
    ): View {
        $sesiService->closeExpiredSessions();

        $dosen = $request->user()->dosen;
        abort_unless($dosen !== null, 403, 'Profil dosen belum terhubung.');

        $options = $this->ownedOptions($dosen);
        $filters = $request->validated();
        $this->authorizeOwnedFilters($filters, $options);

        $recap = $reportService->buildRecap($filters, $dosen);
        $rows = $reportService->paginateCollection($recap['rows'], 15, $request);

        return view('dosen.rekap.index', [
            'dosen' => $dosen,
            'rows' => $rows,
            'summary' => $recap['summary'],
            'totalSesiUnik' => $recap['total_sesi_unik'],
            'kelasList' => $options['kelas'],
            'mataKuliahList' => $options['mata_kuliah'],
            'filters' => $filters,
        ]);
    }

    public function exportCsv(
        RekapFilterRequest $request,
        SesiPresensiService $sesiService,
        AttendanceReportService $reportService
    ): StreamedResponse {
        $sesiService->closeExpiredSessions();

        $dosen = $request->user()->dosen;
        abort_unless($dosen !== null, 403, 'Profil dosen belum terhubung.');

        $options = $this->ownedOptions($dosen);
        $filters = $request->validated();
        $this->authorizeOwnedFilters($filters, $options);

        $recap = $reportService->buildRecap($filters, $dosen);

        $headers = [
            'Kelas',
            'Mata Kuliah',
            'NIM',
            'Nama Mahasiswa',
            'Hadir',
            'Izin',
            'Sakit',
            'Alfa',
            'Total Sesi Wajib',
            'Persentase Kehadiran (%)',
            'Keterangan',
        ];

        $csvRows = $recap['rows']->map(fn (array $row) => [
            $row['kelas'],
            $row['mata_kuliah'],
            $row['nim'],
            $row['nama'],
            $row['H'],
            $row['I'],
            $row['S'],
            $row['A'],
            $row['total_sesi_ditutup'],
            $row['persentase'] !== null ? number_format($row['persentase'], 2, '.', '') : '',
            $row['status_keterangan'],
        ]);

        $filename = 'rekap-presensi-dosen-'.now()->format('Y-m-d').'.csv';

        return $reportService->streamCsvResponse($filename, $headers, $csvRows);
    }

    public function print(
        RekapFilterRequest $request,
        SesiPresensiService $sesiService,
        AttendanceReportService $reportService
    ): View {
        $sesiService->closeExpiredSessions();

        $dosen = $request->user()->dosen;
        abort_unless($dosen !== null, 403, 'Profil dosen belum terhubung.');

        $options = $this->ownedOptions($dosen);
        $filters = $request->validated();
        $this->authorizeOwnedFilters($filters, $options);

        $recap = $reportService->buildRecap($filters, $dosen);

        $selectedKelas = ! empty($filters['kelas_id'])
            ? $options['kelas']->firstWhere('id', (int) $filters['kelas_id'])
            : null;
        $selectedMk = ! empty($filters['mata_kuliah_id'])
            ? $options['mata_kuliah']->firstWhere('id', (int) $filters['mata_kuliah_id'])
            : null;

        return view('dosen.rekap.print', [
            'dosen' => $dosen,
            'rows' => $recap['rows'],
            'summary' => $recap['summary'],
            'totalSesiUnik' => $recap['total_sesi_unik'],
            'selectedKelas' => $selectedKelas,
            'selectedMk' => $selectedMk,
            'filters' => $filters,
            'printedAt' => now(),
        ]);
    }

    /**
     * @return array{kelas: Collection, mata_kuliah: Collection}
     */
    private function ownedOptions(Dosen $dosen): array
    {
        $ownedKmk = KelasMataKuliah::query()
            ->with(['kelas', 'mataKuliah'])
            ->where('dosen_id', $dosen->id)
            ->orderBy('kelas_id')
            ->get();

        return [
            'kelas' => $ownedKmk->pluck('kelas')->filter()->unique('id')->sortBy('nama')->values(),
            'mata_kuliah' => $ownedKmk->pluck('mataKuliah')->filter()->unique('id')->sortBy('nama')->values(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array{kelas: Collection, mata_kuliah: Collection}  $options
     */
    private function authorizeOwnedFilters(array $filters, array $options): void
    {
        if (! empty($filters['kelas_id'])) {
            abort_unless(
                $options['kelas']->contains('id', (int) $filters['kelas_id']),
                403,
                'Anda tidak berhak mengakses rekap kelas dosen lain.'
            );
        }

        if (! empty($filters['mata_kuliah_id'])) {
            abort_unless(
                $options['mata_kuliah']->contains('id', (int) $filters['mata_kuliah_id']),
                403,
                'Anda tidak berhak mengakses rekap mata kuliah dosen lain.'
            );
        }
    }
}
