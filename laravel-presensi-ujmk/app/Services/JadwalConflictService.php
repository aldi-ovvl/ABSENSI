<?php

namespace App\Services;

use App\Models\JadwalPerkuliahan;
use App\Models\KelasMataKuliah;

class JadwalConflictService
{
    /**
     * Format string waktu (HH:MM atau HH:MM:SS) menjadi HH:MM:SS untuk perbandingan konsisten.
     */
    public function normalizeTime(?string $time): string
    {
        if ($time === null || trim($time) === '') {
            return '';
        }

        $trimmed = trim($time);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $trimmed, $matches)) {
            return sprintf(
                '%02d:%02d:%02d',
                (int) $matches[1],
                (int) $matches[2],
                isset($matches[3]) ? (int) $matches[3] : 0
            );
        }

        return $trimmed;
    }

    /**
     * Normalisasi nama ruangan agar pengecekan tidak peka huruf besar/kecil atau spasi berlebih.
     */
    public function normalizeRoom(?string $ruangan): string
    {
        if ($ruangan === null) {
            return '';
        }

        return mb_strtolower(preg_replace('/\s+/', ' ', trim($ruangan)) ?? '');
    }

    /**
     * Periksa bentrok jadwal aktif untuk dosen, kelas, dan ruangan pada periode akademik dan hari yang sama.
     * Jadwal berurutan tepat (jam_selesai == jam_mulai jadwal lain) TIDAK dianggap bentrok.
     *
     * @return array<string, list<string>>
     */
    public function findConflicts(
        int $kelasMataKuliahId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        ?string $ruangan = null,
        ?int $ignoreJadwalId = null,
        ?int $overrideDosenId = null,
        ?int $overrideKelasId = null
    ): array {
        $target = KelasMataKuliah::query()
            ->with(['kelas', 'mataKuliah', 'dosen'])
            ->find($kelasMataKuliahId);

        if (! $target) {
            return [];
        }

        $dosenId = $overrideDosenId ?? (int) $target->dosen_id;
        $kelasId = $overrideKelasId ?? (int) $target->kelas_id;
        $tahunAjaran = $target->tahun_ajaran;
        $semester = $target->semester;

        $start = $this->normalizeTime($jamMulai);
        $end = $this->normalizeTime($jamSelesai);
        $normalizedRoom = $this->normalizeRoom($ruangan);

        if ($start === '' || $end === '' || $start >= $end) {
            return [];
        }

        $candidates = JadwalPerkuliahan::query()
            ->with([
                'kelasMataKuliah.kelas',
                'kelasMataKuliah.mataKuliah',
                'kelasMataKuliah.dosen',
            ])
            ->where('is_active', true)
            ->where('hari', $hari)
            ->when($ignoreJadwalId !== null, fn ($q) => $q->whereKeyNot($ignoreJadwalId))
            ->whereHas('kelasMataKuliah', function ($q) use ($tahunAjaran, $semester) {
                $q->where('is_active', true)
                    ->where('tahun_ajaran', $tahunAjaran)
                    ->where('semester', $semester);
            })
            ->get();

        $errors = [];

        foreach ($candidates as $existing) {
            $existingStart = $this->normalizeTime($existing->jam_mulai);
            $existingEnd = $this->normalizeTime($existing->jam_selesai);

            // Syarat tumpang tindih ketat: back-to-back (selesai == mulai) bukan bentrok.
            $overlaps = $existingStart < $end && $existingEnd > $start;
            if (! $overlaps) {
                continue;
            }

            $existingKmk = $existing->kelasMataKuliah;
            if (! $existingKmk) {
                continue;
            }

            $rentang = substr($existingStart, 0, 5).'–'.substr($existingEnd, 0, 5);
            $labelMk = $existingKmk->mataKuliah?->nama ?? 'Mata Kuliah';
            $labelKelas = $existingKmk->kelas?->nama ?? 'Kelas';
            $labelDosen = $existingKmk->dosen?->nama_lengkap ?? 'Dosen';

            if ((int) $existingKmk->dosen_id === $dosenId) {
                $errors['jam_mulai'][] = sprintf(
                    'Jadwal dosen bentrok dengan %s (%s) pada hari %s pukul %s.',
                    $labelMk,
                    $labelKelas,
                    $hari,
                    $rentang
                );
            }

            if ((int) $existingKmk->kelas_id === $kelasId) {
                $errors['jam_mulai'][] = sprintf(
                    'Jadwal kelas %s bentrok dengan %s (%s) pada hari %s pukul %s.',
                    $labelKelas,
                    $labelMk,
                    $labelDosen,
                    $hari,
                    $rentang
                );
            }

            if ($normalizedRoom !== '') {
                $existingRoom = $this->normalizeRoom($existing->ruangan);
                if ($existingRoom !== '' && $existingRoom === $normalizedRoom) {
                    $errors['ruangan'][] = sprintf(
                        'Ruangan %s sudah digunakan oleh %s (%s) pada hari %s pukul %s.',
                        trim((string) $existing->ruangan),
                        $labelMk,
                        $labelKelas,
                        $hari,
                        $rentang
                    );
                }
            }
        }

        // Hilangkan pesan duplikat jika satu jadwal menyebabkan pesan identik.
        foreach ($errors as $field => $messages) {
            $errors[$field] = array_values(array_unique($messages));
        }

        return $errors;
    }

    /**
     * Periksa apakah perubahan dosen/kelas pada sebuah KelasMataKuliah memicu bentrok
     * pada jadwal aktif yang sudah terdaftar untuk penugasan tersebut.
     *
     * @return list<string>
     */
    public function findAssignmentConflicts(
        KelasMataKuliah $penugasan,
        int $newDosenId,
        int $newKelasId,
        string $newTahunAjaran,
        string $newSemester,
        string $actionLabel = 'Perubahan penugasan'
    ): array {
        $messages = [];
        $activeSchedules = $penugasan->jadwal()->where('is_active', true)->get();

        if ($activeSchedules->isEmpty()) {
            return [];
        }

        foreach ($activeSchedules as $jadwal) {
            $start = $this->normalizeTime($jadwal->jam_mulai);
            $end = $this->normalizeTime($jadwal->jam_selesai);
            $room = $this->normalizeRoom($jadwal->ruangan);

            $candidates = JadwalPerkuliahan::query()
                ->with(['kelasMataKuliah.kelas', 'kelasMataKuliah.mataKuliah', 'kelasMataKuliah.dosen'])
                ->where('is_active', true)
                ->where('hari', $jadwal->hari)
                ->whereKeyNot($jadwal->id)
                ->whereHas('kelasMataKuliah', function ($q) use ($newTahunAjaran, $newSemester) {
                    $q->where('is_active', true)
                        ->where('tahun_ajaran', $newTahunAjaran)
                        ->where('semester', $newSemester);
                })
                ->get();

            foreach ($candidates as $existing) {
                $existingStart = $this->normalizeTime($existing->jam_mulai);
                $existingEnd = $this->normalizeTime($existing->jam_selesai);

                if (! ($existingStart < $end && $existingEnd > $start)) {
                    continue;
                }

                $kmk = $existing->kelasMataKuliah;
                if (! $kmk) {
                    continue;
                }

                $rentang = substr($existingStart, 0, 5).'–'.substr($existingEnd, 0, 5);
                $mkNama = $kmk->mataKuliah?->nama ?? 'Mata Kuliah';
                $kelasNama = $kmk->kelas?->nama ?? 'Kelas';

                if ((int) $kmk->dosen_id === $newDosenId) {
                    $messages[] = "{$actionLabel} menyebabkan bentrok jadwal dosen pada {$jadwal->hari} {$rentang} dengan {$mkNama} ({$kelasNama}).";
                }

                if ((int) $kmk->kelas_id === $newKelasId) {
                    $messages[] = "{$actionLabel} menyebabkan bentrok jadwal kelas pada {$jadwal->hari} {$rentang} dengan {$mkNama}.";
                }

                if ($room !== '' && $this->normalizeRoom($existing->ruangan) === $room) {
                    $messages[] = "{$actionLabel} menyebabkan bentrok ruangan {$jadwal->ruangan} pada {$jadwal->hari} {$rentang} dengan {$mkNama} ({$kelasNama}).";
                }
            }
        }

        return array_values(array_unique($messages));
    }
}
