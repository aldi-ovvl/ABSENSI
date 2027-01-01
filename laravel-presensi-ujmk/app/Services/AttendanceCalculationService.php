<?php

namespace App\Services;

use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\PesertaKelas;
use App\Models\Presensi;
use App\Models\SesiPresensi;
use Illuminate\Support\Collection;

class AttendanceCalculationService
{
    public const THRESHOLD_PERSEN = 75.0;

    /**
     * Hitung persentase kehadiran mahasiswa berdasarkan rumus resmi:
     * (Jumlah Hadir / Jumlah Sesi Ditutup yang menjadi kewajiban) x 100%.
     *
     * @return array{
     *     H: int,
     *     I: int,
     *     S: int,
     *     A: int,
     *     total_sesi_ditutup: int,
     *     persentase: float|null,
     *     persentase_formatted: string,
     *     ambang_batas: float,
     *     memenuhi_batas: bool|null
     * }
     */
    public function calculateForMahasiswa(
        Mahasiswa $mahasiswa,
        ?int $kelasMataKuliahId = null,
        ?string $dariTanggal = null,
        ?string $sampaiTanggal = null
    ): array {
        $pesertaQuery = PesertaKelas::query()->where('mahasiswa_id', $mahasiswa->id);
        if ($kelasMataKuliahId !== null) {
            $pesertaQuery->where('kelas_mata_kuliah_id', $kelasMataKuliahId);
        }

        $pesertaMap = $pesertaQuery->get()->keyBy('kelas_mata_kuliah_id');

        if ($pesertaMap->isEmpty()) {
            return $this->buildResult(0, 0, 0, 0, 0);
        }

        $kmkIds = $pesertaMap->keys()->all();

        $closedSessions = SesiPresensi::query()
            ->with('jadwal:id,kelas_mata_kuliah_id')
            ->where('status', 'ditutup')
            ->whereHas('jadwal', fn ($q) => $q->whereIn('kelas_mata_kuliah_id', $kmkIds))
            ->when($dariTanggal !== null && $dariTanggal !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dariTanggal))
            ->when($sampaiTanggal !== null && $sampaiTanggal !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampaiTanggal))
            ->get();

        if ($closedSessions->isEmpty()) {
            return $this->buildResult(0, 0, 0, 0, 0);
        }

        $presensiMap = Presensi::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('sesi_presensi_id', $closedSessions->pluck('id')->all())
            ->get()
            ->keyBy('sesi_presensi_id');

        $counts = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0];
        $totalDitutup = 0;

        foreach ($closedSessions as $sesi) {
            $kmkId = $sesi->jadwal?->kelas_mata_kuliah_id;
            if (! $kmkId || ! $pesertaMap->has($kmkId)) {
                continue;
            }

            /** @var PesertaKelas $peserta */
            $peserta = $pesertaMap->get($kmkId);
            $record = $presensiMap->get($sesi->id);

            $isObliged = in_array($peserta->status, ['aktif', 'mengulang'], true)
                ? $peserta->isEligibleForSession($sesi)
                : $record !== null;

            if (! $isObliged) {
                continue;
            }

            $totalDitutup++;

            if ($record && isset($counts[$record->status])) {
                $counts[$record->status]++;
            } else {
                $counts['A']++;
            }
        }

        return $this->buildResult(
            $counts['H'],
            $counts['I'],
            $counts['S'],
            $counts['A'],
            $totalDitutup
        );
    }

    /**
     * Hitung rata-rata kehadiran kelas berdasarkan seluruh kewajiban peserta pada sesi berstatus ditutup.
     *
     * @return array{
     *     H: int,
     *     I: int,
     *     S: int,
     *     A: int,
     *     total_sesi_ditutup: int,
     *     persentase: float|null,
     *     persentase_formatted: string,
     *     ambang_batas: float,
     *     memenuhi_batas: bool|null
     * }
     */
    public function calculateForClass(
        KelasMataKuliah $kmk,
        ?string $dariTanggal = null,
        ?string $sampaiTanggal = null
    ): array {
        $pesertaList = PesertaKelas::query()
            ->where('kelas_mata_kuliah_id', $kmk->id)
            ->get();

        if ($pesertaList->isEmpty()) {
            return $this->buildResult(0, 0, 0, 0, 0);
        }

        $closedSessions = SesiPresensi::query()
            ->where('status', 'ditutup')
            ->whereHas('jadwal', fn ($q) => $q->where('kelas_mata_kuliah_id', $kmk->id))
            ->when($dariTanggal !== null && $dariTanggal !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dariTanggal))
            ->when($sampaiTanggal !== null && $sampaiTanggal !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampaiTanggal))
            ->get();

        if ($closedSessions->isEmpty()) {
            return $this->buildResult(0, 0, 0, 0, 0);
        }

        $presensiMap = Presensi::query()
            ->whereIn('sesi_presensi_id', $closedSessions->pluck('id')->all())
            ->get()
            ->groupBy('sesi_presensi_id')
            ->map(fn ($group) => $group->keyBy('mahasiswa_id'));

        $counts = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0];
        $denominator = 0;

        foreach ($closedSessions as $sesi) {
            $sessionRecords = $presensiMap->get($sesi->id, collect());

            foreach ($pesertaList as $peserta) {
                $record = $sessionRecords->get($peserta->mahasiswa_id);
                $isObliged = in_array($peserta->status, ['aktif', 'mengulang'], true)
                    ? $peserta->isEligibleForSession($sesi)
                    : $record !== null;

                if (! $isObliged) {
                    continue;
                }

                $denominator++;
                if ($record && isset($counts[$record->status])) {
                    $counts[$record->status]++;
                } else {
                    $counts['A']++;
                }
            }
        }

        return $this->buildResult(
            $counts['H'],
            $counts['I'],
            $counts['S'],
            $counts['A'],
            $denominator
        );
    }

    /**
     * Hitung persentase kehadiran gabungan seluruh kelas berdasarkan rumus resmi yang sama
     * (total hadir dibagi total kewajiban sesi ditutup di seluruh kelas).
     *
     * @param  iterable<int, KelasMataKuliah>  $kelasMataKuliahList
     * @return array{
     *     H: int,
     *     I: int,
     *     S: int,
     *     A: int,
     *     total_sesi_ditutup: int,
     *     persentase: float|null,
     *     persentase_formatted: string,
     *     ambang_batas: float,
     *     memenuhi_batas: bool|null
     * }
     */
    public function calculateOverall(iterable $kelasMataKuliahList): array
    {
        $counts = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0];
        $denominator = 0;

        foreach ($kelasMataKuliahList as $kmk) {
            $stat = $this->calculateForClass($kmk);
            $counts['H'] += $stat['H'];
            $counts['I'] += $stat['I'];
            $counts['S'] += $stat['S'];
            $counts['A'] += $stat['A'];
            $denominator += $stat['total_sesi_ditutup'];
        }

        return $this->buildResult(
            $counts['H'],
            $counts['I'],
            $counts['S'],
            $counts['A'],
            $denominator
        );
    }

    /**
     * Hitung statistik satu peserta kelas dari data sesi & presensi yang sudah di-preload (tanpa N+1).
     *
     * @param  iterable<int, SesiPresensi>  $closedSessions
     * @param  Collection<int, Collection<int, Presensi>>  $presensiBySesi
     * @return array{
     *     H: int,
     *     I: int,
     *     S: int,
     *     A: int,
     *     total_sesi_ditutup: int,
     *     persentase: float|null,
     *     persentase_formatted: string,
     *     ambang_batas: float,
     *     memenuhi_batas: bool|null
     * }
     */
    public function calculateFromLoadedData(
        PesertaKelas $peserta,
        iterable $closedSessions,
        Collection $presensiBySesi
    ): array {
        $counts = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0];
        $totalDitutup = 0;

        foreach ($closedSessions as $sesi) {
            if ($sesi->status !== 'ditutup') {
                continue;
            }

            $sessionRecords = $presensiBySesi->get($sesi->id);
            $record = $sessionRecords instanceof Collection ? $sessionRecords->get($peserta->mahasiswa_id) : null;

            $isObliged = in_array($peserta->status, ['aktif', 'mengulang'], true)
                ? $peserta->isEligibleForSession($sesi)
                : $record !== null;

            if (! $isObliged) {
                continue;
            }

            $totalDitutup++;
            if ($record && isset($counts[$record->status])) {
                $counts[$record->status]++;
            } else {
                $counts['A']++;
            }
        }

        return $this->buildResult(
            $counts['H'],
            $counts['I'],
            $counts['S'],
            $counts['A'],
            $totalDitutup
        );
    }

    /**
     * Gabungkan beberapa hasil perhitungan AttendanceCalculationService menjadi ringkasan berbobot resmi.
     *
     * @param  iterable<int, array<string, mixed>>  $results
     * @return array{
     *     H: int,
     *     I: int,
     *     S: int,
     *     A: int,
     *     total_sesi_ditutup: int,
     *     persentase: float|null,
     *     persentase_formatted: string,
     *     ambang_batas: float,
     *     memenuhi_batas: bool|null
     * }
     */
    public function summarizeResults(iterable $results): array
    {
        $h = 0;
        $i = 0;
        $s = 0;
        $a = 0;
        $total = 0;

        foreach ($results as $stat) {
            $h += (int) ($stat['H'] ?? 0);
            $i += (int) ($stat['I'] ?? 0);
            $s += (int) ($stat['S'] ?? 0);
            $a += (int) ($stat['A'] ?? 0);
            $total += (int) ($stat['total_sesi_ditutup'] ?? 0);
        }

        return $this->buildResult($h, $i, $s, $a, $total);
    }

    public function formatPercentage(?float $percentage): string
    {
        if ($percentage === null) {
            return '-';
        }

        return number_format($percentage, 2, '.', '').'%';
    }

    /**
     * @return array{
     *     H: int,
     *     I: int,
     *     S: int,
     *     A: int,
     *     total_sesi_ditutup: int,
     *     persentase: float|null,
     *     persentase_formatted: string,
     *     ambang_batas: float,
     *     memenuhi_batas: bool|null
     * }
     */
    private function buildResult(int $h, int $i, int $s, int $a, int $totalDitutup): array
    {
        $persentase = $totalDitutup > 0 ? round(($h / $totalDitutup) * 100, 2) : null;

        return [
            'H' => $h,
            'I' => $i,
            'S' => $s,
            'A' => $a,
            'total_sesi_ditutup' => $totalDitutup,
            'persentase' => $persentase,
            'persentase_formatted' => $this->formatPercentage($persentase),
            'ambang_batas' => self::THRESHOLD_PERSEN,
            'memenuhi_batas' => $persentase !== null ? $persentase >= self::THRESHOLD_PERSEN : null,
        ];
    }
}
