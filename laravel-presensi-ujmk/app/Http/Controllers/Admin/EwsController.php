<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EwsFilterRequest;
use App\Models\Kelas;
use App\Models\ProgramStudi;
use App\Services\AttendanceReportService;
use App\Services\SesiPresensiService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EwsController extends Controller
{
    public function index(
        EwsFilterRequest $request,
        SesiPresensiService $sesiService,
        AttendanceReportService $reportService
    ): View {
        $sesiService->closeExpiredSessions();

        $filters = $request->validated();
        $ews = $reportService->buildEws($filters);
        $rows = $reportService->paginateCollection($ews['rows'], 20, $request);

        return view('admin.ews.index', array_merge(
            $this->filterOptions($filters),
            [
                'rows' => $rows,
                'summary' => $ews['summary'],
                'totalKasus' => $ews['total_kasus'],
                'totalMahasiswa' => $ews['total_mahasiswa'],
                'totalSesiUnik' => $ews['total_sesi_unik'],
                'ambangBatas' => $ews['ambang_batas'],
                'filters' => $filters,
            ]
        ));
    }

    public function exportCsv(
        EwsFilterRequest $request,
        SesiPresensiService $sesiService,
        AttendanceReportService $reportService
    ): StreamedResponse {
        $sesiService->closeExpiredSessions();

        $filters = $request->validated();
        $ews = $reportService->buildEws($filters);

        $headers = [
            'NIM',
            'Nama Mahasiswa',
            'Program Studi',
            'Kelas',
            'Mata Kuliah',
            'Dosen Pengampu',
            'Total Sesi Wajib Tertutup',
            'Hadir',
            'Izin',
            'Sakit',
            'Alfa',
            'Persentase Kehadiran (%)',
        ];

        $csvRows = $ews['rows']->map(fn (array $row) => [
            $row['nim'],
            $row['nama'],
            $row['program_studi'],
            $row['kelas'],
            $row['mata_kuliah'],
            $row['dosen'],
            $row['total_sesi_ditutup'],
            $row['H'],
            $row['I'],
            $row['S'],
            $row['A'],
            $row['persentase'] !== null ? number_format($row['persentase'], 2, '.', '') : '',
        ]);

        $filename = 'ews-kehadiran-admin-'.now()->format('Y-m-d').'.csv';

        return $reportService->streamCsvResponse($filename, $headers, $csvRows);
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
        ];
    }
}
