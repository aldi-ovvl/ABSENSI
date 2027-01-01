<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LaporanFilterRequest;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Services\AttendanceReportService;
use App\Services\SesiPresensiService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanPresensiController extends Controller
{
    public function index(
        LaporanFilterRequest $request,
        SesiPresensiService $sesiService,
        AttendanceReportService $reportService
    ): View {
        $sesiService->closeExpiredSessions();

        $filters = $request->validated();
        $recap = $reportService->buildRecap($filters, null);
        $rows = $reportService->paginateCollection($recap['rows'], 20, $request);

        return view('admin.laporan.index', array_merge(
            $this->filterOptions($filters),
            [
                'rows' => $rows,
                'summary' => $recap['summary'],
                'totalSesiUnik' => $recap['total_sesi_unik'],
                'filters' => $filters,
            ]
        ));
    }

    public function exportCsv(
        LaporanFilterRequest $request,
        SesiPresensiService $sesiService,
        AttendanceReportService $reportService
    ): StreamedResponse {
        $sesiService->closeExpiredSessions();

        $filters = $request->validated();
        $recap = $reportService->buildRecap($filters, null);

        $headers = [
            'Program Studi',
            'Kelas',
            'Mata Kuliah',
            'Dosen Pengampu',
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
            $row['program_studi'],
            $row['kelas'],
            $row['mata_kuliah'],
            $row['dosen'],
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

        $filename = 'laporan-presensi-admin-'.now()->format('Y-m-d').'.csv';

        return $reportService->streamCsvResponse($filename, $headers, $csvRows);
    }

    public function print(
        LaporanFilterRequest $request,
        SesiPresensiService $sesiService,
        AttendanceReportService $reportService
    ): View {
        $sesiService->closeExpiredSessions();

        $filters = $request->validated();
        $recap = $reportService->buildRecap($filters, null);
        $options = $this->filterOptions($filters);

        return view('admin.laporan.print', [
            'rows' => $recap['rows'],
            'summary' => $recap['summary'],
            'totalSesiUnik' => $recap['total_sesi_unik'],
            'selectedProdi' => ! empty($filters['program_studi_id'])
                ? $options['programStudiList']->firstWhere('id', (int) $filters['program_studi_id'])
                : null,
            'selectedKelas' => ! empty($filters['kelas_id'])
                ? $options['kelasList']->firstWhere('id', (int) $filters['kelas_id'])
                : null,
            'selectedMk' => ! empty($filters['mata_kuliah_id'])
                ? $options['mataKuliahList']->firstWhere('id', (int) $filters['mata_kuliah_id'])
                : null,
            'selectedDosen' => ! empty($filters['dosen_id'])
                ? $options['dosenList']->firstWhere('id', (int) $filters['dosen_id'])
                : null,
            'filters' => $filters,
            'printedAt' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function filterOptions(array $filters): array
    {
        $prodiId = ! empty($filters['program_studi_id']) ? (int) $filters['program_studi_id'] : null;

        return [
            'programStudiList' => ProgramStudi::query()->orderBy('nama')->get(),
            'kelasList' => Kelas::query()
                ->when($prodiId !== null, fn ($q) => $q->where('program_studi_id', $prodiId))
                ->orderBy('nama')
                ->get(),
            'mataKuliahList' => MataKuliah::query()
                ->when($prodiId !== null, fn ($q) => $q->where('program_studi_id', $prodiId))
                ->orderBy('nama')
                ->get(),
            'dosenList' => Dosen::query()->orderBy('nama_lengkap')->get(),
        ];
    }
}
