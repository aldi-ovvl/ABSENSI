<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\JadwalPerkuliahan;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\PesertaKelas;
use App\Models\Presensi;
use App\Models\PresensiKoreksiLog;
use App\Models\SesiPerpanjanganLog;
use App\Models\SesiPresensi;
use App\Models\User;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SesiPresensiService
{
    /**
     * Alfabet tanpa karakter ambigu (O/0, I/1) agar mudah dibaca & diketik di kelas.
     */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const CODE_LENGTH = 8;

    public function normalizeCode(string $rawCode): string
    {
        return strtoupper(trim($rawCode));
    }

    public function hashCode(string $rawCode): string
    {
        $normalized = $this->normalizeCode($rawCode);
        $key = (string) config('app.key');

        return hash_hmac('sha256', $normalized, $key);
    }

    public function generateCode(int $length = self::CODE_LENGTH): string
    {
        $alphabetLength = strlen(self::CODE_ALPHABET);
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, $alphabetLength - 1)];
        }

        return $code;
    }

    /**
     * @return array{sesi: SesiPresensi, kode: string}
     */
    public function openSession(
        Dosen $dosen,
        JadwalPerkuliahan $jadwal,
        int $durasiMenit,
        ?string $materi = null,
        ?string $catatan = null,
        ?int $pertemuanKe = null
    ): array {
        if ($durasiMenit < 5 || $durasiMenit > 240) {
            throw new DomainException('Durasi sesi presensi harus antara 5 sampai 240 menit.');
        }

        return DB::transaction(function () use ($dosen, $jadwal, $durasiMenit, $materi, $catatan, $pertemuanKe): array {
            $lockedJadwal = JadwalPerkuliahan::query()
                ->with(['kelasMataKuliah.kelas', 'kelasMataKuliah.mataKuliah'])
                ->whereKey($jadwal->id)
                ->lockForUpdate()
                ->firstOrFail();

            $kmk = $lockedJadwal->kelasMataKuliah;
            if (! $lockedJadwal->is_active || ! $kmk || ! $kmk->is_active) {
                throw new DomainException('Jadwal atau penugasan perkuliahan sedang nonaktif.');
            }

            if ((int) $kmk->dosen_id !== (int) $dosen->id) {
                throw new DomainException('Anda tidak berhak membuka sesi untuk jadwal ini.');
            }

            // Kunci baris kelas untuk mencegah dua sesi aktif bersamaan pada kelas yang sama.
            $kelas = Kelas::query()
                ->whereKey($kmk->kelas_id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = now();

            // Tutup otomatis sesi kedaluwarsa milik kelas ini terlebih dahulu jika ada.
            $existingOpen = SesiPresensi::query()
                ->where('status', 'dibuka')
                ->where(function ($q) use ($kelas) {
                    $q->where('kelas_id', $kelas->id)
                        ->orWhere(function ($sub) use ($kelas) {
                            $sub->whereNull('kelas_id')
                                ->whereHas('jadwal.kelasMataKuliah', fn ($k) => $k->where('kelas_id', $kelas->id));
                        });
                })
                ->lockForUpdate()
                ->get();

            foreach ($existingOpen as $candidate) {
                if ($candidate->waktu_tutup && $candidate->waktu_tutup->lessThan($now)) {
                    $this->closeLockedSession($candidate, null, true, $now);
                } else {
                    throw new DomainException('Kelas '.$kelas->nama.' sudah memiliki sesi presensi aktif. Tutup sesi aktif terlebih dahulu sebelum membuka sesi baru.');
                }
            }

            $nextPertemuan = $pertemuanKe;
            if ($nextPertemuan === null) {
                $maxPertemuan = (int) SesiPresensi::withTrashed()
                    ->where('jadwal_perkuliahan_id', $lockedJadwal->id)
                    ->max('pertemuan_ke');
                $nextPertemuan = $maxPertemuan + 1;
            } else {
                $existsPertemuan = SesiPresensi::withTrashed()
                    ->where('jadwal_perkuliahan_id', $lockedJadwal->id)
                    ->where('pertemuan_ke', $nextPertemuan)
                    ->exists();
                if ($existsPertemuan) {
                    throw new DomainException("Pertemuan ke-{$nextPertemuan} sudah ada pada jadwal ini.");
                }
            }

            $plainCode = null;
            $codeHash = null;
            for ($attempt = 0; $attempt < 10; $attempt++) {
                $candidateCode = $this->generateCode();
                $candidateHash = $this->hashCode($candidateCode);
                $collision = SesiPresensi::withTrashed()
                    ->where('kode_sesi_hash', $candidateHash)
                    ->orWhere('kode_sesi', $candidateCode)
                    ->exists();
                if (! $collision) {
                    $plainCode = $candidateCode;
                    $codeHash = $candidateHash;
                    break;
                }
            }

            if ($plainCode === null || $codeHash === null) {
                throw new DomainException('Gagal membuat kode presensi unik. Silakan coba lagi.');
            }

            $sesi = SesiPresensi::query()->create([
                'jadwal_perkuliahan_id' => $lockedJadwal->id,
                'kelas_id' => $kelas->id,
                'dosen_id' => $dosen->id,
                'pertemuan_ke' => $nextPertemuan,
                'tanggal' => $now->toDateString(),
                'kode_sesi' => null,
                'kode_sesi_hash' => $codeHash,
                'kode_sesi_encrypted' => Crypt::encryptString($plainCode),
                'materi' => $materi !== null && trim($materi) !== '' ? trim($materi) : null,
                'waktu_buka' => $now,
                'waktu_tutup' => $now->copy()->addMinutes($durasiMenit),
                'status' => 'dibuka',
                'wajib_gps' => false,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
            ]);

            return [
                'sesi' => $sesi,
                'kode' => $plainCode,
            ];
        });
    }

    public function extendSession(
        SesiPresensi $sesi,
        User $actor,
        int $tambahMenit,
        ?string $catatan = null
    ): SesiPresensi {
        if ($tambahMenit < 1 || $tambahMenit > 180) {
            throw new DomainException('Perpanjangan waktu harus antara 1 sampai 180 menit.');
        }

        return DB::transaction(function () use ($sesi, $actor, $tambahMenit, $catatan): SesiPresensi {
            $locked = SesiPresensi::query()
                ->whereKey($sesi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'dibuka') {
                throw new DomainException('Sesi yang sudah ditutup atau tidak aktif tidak dapat diperpanjang.');
            }

            $now = now();
            if ($locked->waktu_tutup && $locked->waktu_tutup->lessThan($now)) {
                $this->closeLockedSession($locked, null, true, $now);

                throw new DomainException('Sesi sudah melewati waktu berakhir dan telah ditutup otomatis sehingga tidak dapat diperpanjang.');
            }

            $before = $locked->waktu_tutup->copy();
            $after = $before->copy()->addMinutes($tambahMenit);

            if (! $after->greaterThan($before)) {
                throw new DomainException('Waktu berakhir baru harus lebih besar daripada waktu berakhir sebelumnya.');
            }

            $locked->update([
                'waktu_tutup' => $after,
            ]);

            SesiPerpanjanganLog::query()->create([
                'sesi_presensi_id' => $locked->id,
                'waktu_tutup_sebelum' => $before,
                'waktu_tutup_sesudah' => $after,
                'tambah_menit' => $tambahMenit,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
                'diperpanjang_oleh' => $actor->id,
                'diperpanjang_pada' => $now,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Menutup sesi secara manual atau otomatis dan membuat Alfa bagi peserta wajib yang belum presensi.
     *
     * @return array{closed: bool, created_alfa: int, sesi: SesiPresensi}
     */
    public function closeSession(SesiPresensi $sesi, ?User $actor = null, bool $isAutomatic = false): array
    {
        return DB::transaction(function () use ($sesi, $actor, $isAutomatic): array {
            $locked = SesiPresensi::query()
                ->with(['jadwal.kelasMataKuliah'])
                ->whereKey($sesi->id)
                ->lockForUpdate()
                ->firstOrFail();

            return $this->closeLockedSession($locked, $actor, $isAutomatic, now());
        });
    }

    /**
     * Menutup seluruh sesi yang melewati waktu_tutup secara aman & idempotent.
     *
     * @return array{closed_sessions: int, created_alfa: int}
     */
    public function closeExpiredSessions(): array
    {
        $now = now();
        $expiredIds = SesiPresensi::query()
            ->where('status', 'dibuka')
            ->whereNotNull('waktu_tutup')
            ->where('waktu_tutup', '<', $now)
            ->orderBy('id')
            ->pluck('id');

        $closedSessions = 0;
        $createdAlfa = 0;

        foreach ($expiredIds as $id) {
            $result = DB::transaction(function () use ($id, $now): array {
                $locked = SesiPresensi::query()
                    ->with(['jadwal.kelasMataKuliah'])
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->first();

                if (! $locked || $locked->status !== 'dibuka' || ! $locked->waktu_tutup || ! $locked->waktu_tutup->lessThan($now)) {
                    return ['closed' => false, 'created_alfa' => 0];
                }

                return $this->closeLockedSession($locked, null, true, $now);
            });

            if ($result['closed']) {
                $closedSessions++;
                $createdAlfa += $result['created_alfa'];
            }
        }

        return [
            'closed_sessions' => $closedSessions,
            'created_alfa' => $createdAlfa,
        ];
    }

    /**
     * Validasi kode presensi yang dimasukkan mahasiswa (server-side, constant-time compare).
     *
     * @param  array{latitude?: mixed, longitude?: mixed, akurasi_meter?: mixed}|null  $gpsPayload
     * @return array{ok: bool, reason?: string, message: string, presensi?: Presensi, sesi?: SesiPresensi}
     */
    public function submitCode(
        Mahasiswa $mahasiswa,
        string $rawCode,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?array $gpsPayload = null
    ): array {
        $normalized = $this->normalizeCode($rawCode);
        if ($normalized === '') {
            return [
                'ok' => false,
                'reason' => 'invalid_code',
                'message' => 'Kode presensi wajib diisi.',
            ];
        }

        $inputHash = $this->hashCode($normalized);

        $candidate = SesiPresensi::query()
            ->with(['jadwal.kelasMataKuliah'])
            ->where('kode_sesi_hash', $inputHash)
            ->first();

        if (! $candidate) {
            // Kompatibilitas dengan data sesi lama/seeder yang hanya memiliki kolom kode_sesi
            $legacy = SesiPresensi::query()
                ->with(['jadwal.kelasMataKuliah'])
                ->whereNull('kode_sesi_hash')
                ->where('kode_sesi', $normalized)
                ->first();

            if ($legacy && is_string($legacy->kode_sesi) && hash_equals($this->hashCode($legacy->kode_sesi), $inputHash)) {
                $candidate = $legacy;
            }
        } elseif (is_string($candidate->kode_sesi_hash) && ! hash_equals($candidate->kode_sesi_hash, $inputHash)) {
            $candidate = null;
        }

        if (! $candidate) {
            return [
                'ok' => false,
                'reason' => 'invalid_code',
                'message' => 'Kode presensi tidak valid atau sudah tidak berlaku.',
            ];
        }

        return DB::transaction(function () use ($candidate, $mahasiswa, $ipAddress, $userAgent, $gpsPayload): array {
            $sesi = SesiPresensi::query()
                ->with(['jadwal.kelasMataKuliah.mataKuliah', 'jadwal.kelasMataKuliah.kelas'])
                ->whereKey($candidate->id)
                ->lockForUpdate()
                ->firstOrFail();

            $kmkId = $sesi->jadwal?->kelas_mata_kuliah_id;
            $peserta = $kmkId
                ? PesertaKelas::query()
                    ->where('kelas_mata_kuliah_id', $kmkId)
                    ->where('mahasiswa_id', $mahasiswa->id)
                    ->first()
                : null;

            $isEligible = $peserta !== null && in_array($peserta->status, ['aktif', 'mengulang'], true);
            $now = now();

            // Jika sudah melewati waktu_tutup namun status masih dibuka, tutup otomatis secara aman.
            if ($sesi->status === 'dibuka' && $sesi->waktu_tutup && $sesi->waktu_tutup->lessThan($now)) {
                $this->closeLockedSession($sesi, null, true, $now);

                return [
                    'ok' => false,
                    'reason' => 'expired',
                    'message' => $isEligible
                        ? 'Sesi presensi telah kedaluwarsa dan ditutup.'
                        : 'Kode presensi tidak valid atau sudah tidak berlaku.',
                ];
            }

            if ($sesi->status !== 'dibuka' || ! $sesi->isOpen()) {
                return [
                    'ok' => false,
                    'reason' => 'closed',
                    'message' => $isEligible
                        ? 'Sesi presensi sudah ditutup atau belum dibuka.'
                        : 'Kode presensi tidak valid atau sudah tidak berlaku.',
                ];
            }

            if (! $isEligible) {
                return [
                    'ok' => false,
                    'reason' => 'not_participant',
                    'message' => 'Anda tidak terdaftar sebagai peserta kelas untuk sesi ini.',
                ];
            }

            if (! $peserta->isEligibleForSession($sesi)) {
                return [
                    'ok' => false,
                    'reason' => 'enrolled_after_start',
                    'message' => 'Anda terdaftar di kelas setelah sesi presensi dimulai. Anda tidak dapat melakukan presensi pada sesi ini.',
                ];
            }

            $existing = Presensi::query()
                ->where('sesi_presensi_id', $sesi->id)
                ->where('mahasiswa_id', $mahasiswa->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [
                    'ok' => false,
                    'reason' => 'already_attended',
                    'message' => 'Anda sudah melakukan presensi pada sesi ini.',
                ];
            }

            $gpsValidation = app(GpsAttendanceService::class)->validateSubmissionLocation($gpsPayload);
            if (! $gpsValidation['ok']) {
                return [
                    'ok' => false,
                    'reason' => $gpsValidation['reason'] ?? 'gps_invalid',
                    'message' => $gpsValidation['message'] ?? 'Validasi lokasi GPS gagal.',
                ];
            }

            $gpsData = $gpsValidation['data'];

            try {
                $presensi = Presensi::query()->create([
                    'sesi_presensi_id' => $sesi->id,
                    'mahasiswa_id' => $mahasiswa->id,
                    'status' => 'H',
                    'metode' => $gpsData !== null ? 'gps' : 'kode',
                    'waktu_presensi' => $now,
                    'latitude' => $gpsData['latitude'] ?? null,
                    'longitude' => $gpsData['longitude'] ?? null,
                    'akurasi_meter' => $gpsData['akurasi_meter'] ?? null,
                    'jarak_meter' => $gpsData['jarak_meter'] ?? null,
                    'ip_address' => $ipAddress ? substr($ipAddress, 0, 45) : null,
                    'user_agent' => $userAgent ? substr($userAgent, 0, 255) : null,
                ]);
            } catch (QueryException) {
                return [
                    'ok' => false,
                    'reason' => 'already_attended',
                    'message' => 'Anda sudah melakukan presensi pada sesi ini.',
                ];
            }

            return [
                'ok' => true,
                'presensi' => $presensi,
                'sesi' => $sesi,
                'message' => 'Presensi berhasil dicatat dengan status Hadir.',
            ];
        });
    }

    /**
     * Koreksi status presensi mahasiswa dengan audit log append-only tanpa mengubah waktu asli sesi.
     */
    public function correctStatus(
        SesiPresensi $sesi,
        Mahasiswa $mahasiswa,
        User $actor,
        string $statusSesudah,
        string $alasan
    ): Presensi {
        if (! in_array($statusSesudah, ['H', 'I', 'S', 'A'], true)) {
            throw new DomainException('Status presensi tidak valid. Gunakan H, I, S, atau A.');
        }

        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new DomainException('Alasan koreksi status presensi wajib diisi.');
        }

        return DB::transaction(function () use ($sesi, $mahasiswa, $actor, $statusSesudah, $alasanBersih): Presensi {
            $lockedSesi = SesiPresensi::query()
                ->with(['jadwal.kelasMataKuliah'])
                ->whereKey($sesi->id)
                ->lockForUpdate()
                ->firstOrFail();

            $kmkId = $lockedSesi->jadwal?->kelas_mata_kuliah_id;
            if (! $kmkId) {
                throw new DomainException('Kelas mata kuliah untuk sesi ini tidak ditemukan.');
            }

            $existing = Presensi::query()
                ->where('sesi_presensi_id', $lockedSesi->id)
                ->where('mahasiswa_id', $mahasiswa->id)
                ->lockForUpdate()
                ->first();

            $peserta = PesertaKelas::query()
                ->where('kelas_mata_kuliah_id', $kmkId)
                ->where('mahasiswa_id', $mahasiswa->id)
                ->first();

            if (! $existing && (! $peserta || ! $peserta->isEligibleForSession($lockedSesi))) {
                throw new DomainException('Mahasiswa bukan peserta kelas yang wajib mengikuti sesi ini.');
            }

            $now = now();
            $statusSebelum = $existing?->status;
            $metodeSebelum = $existing?->metode;

            if ($existing) {
                $existing->update([
                    'status' => $statusSesudah,
                    'metode' => 'manual',
                    'dikoreksi_oleh' => $actor->id,
                    'dikoreksi_pada' => $now,
                    'catatan' => $alasanBersih,
                ]);
                $presensi = $existing->fresh();
            } else {
                $presensi = Presensi::query()->create([
                    'sesi_presensi_id' => $lockedSesi->id,
                    'mahasiswa_id' => $mahasiswa->id,
                    'status' => $statusSesudah,
                    'metode' => 'manual',
                    'waktu_presensi' => null,
                    'dikoreksi_oleh' => $actor->id,
                    'dikoreksi_pada' => $now,
                    'catatan' => $alasanBersih,
                ]);
            }

            PresensiKoreksiLog::query()->create([
                'presensi_id' => $presensi->id,
                'sesi_presensi_id' => $lockedSesi->id,
                'mahasiswa_id' => $mahasiswa->id,
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => $statusSesudah,
                'metode_sebelum' => $metodeSebelum,
                'metode_sesudah' => 'manual',
                'alasan' => $alasanBersih,
                'dikoreksi_oleh' => $actor->id,
                'dikoreksi_pada' => $now,
            ]);

            return $presensi;
        });
    }

    /**
     * @return array{closed: bool, created_alfa: int, sesi: SesiPresensi}
     */
    private function closeLockedSession(SesiPresensi $locked, ?User $actor, bool $isAutomatic, $now): array
    {
        if ($locked->status !== 'dibuka') {
            return [
                'closed' => false,
                'created_alfa' => 0,
                'sesi' => $locked,
            ];
        }

        $locked->update([
            'status' => 'ditutup',
            'waktu_ditutup_aktual' => $locked->waktu_ditutup_aktual ?? $now,
            'ditutup_otomatis' => $isAutomatic,
            'ditutup_oleh' => $actor?->id,
            'kode_sesi_encrypted' => null,
        ]);

        $createdAlfa = 0;
        $kmkId = $locked->jadwal?->kelas_mata_kuliah_id;

        if ($kmkId) {
            $pesertaList = PesertaKelas::query()
                ->where('kelas_mata_kuliah_id', $kmkId)
                ->whereIn('status', ['aktif', 'mengulang'])
                ->get();

            $existingMhsIds = Presensi::query()
                ->where('sesi_presensi_id', $locked->id)
                ->pluck('mahasiswa_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $rows = [];
            $catatan = $isAutomatic
                ? 'Alfa otomatis karena sesi telah berakhir.'
                : 'Alfa otomatis saat sesi ditutup oleh dosen.';

            foreach ($pesertaList as $peserta) {
                if (in_array((int) $peserta->mahasiswa_id, $existingMhsIds, true)) {
                    continue;
                }

                if (! $peserta->isEligibleForSession($locked)) {
                    continue;
                }

                $rows[] = [
                    'sesi_presensi_id' => $locked->id,
                    'mahasiswa_id' => $peserta->mahasiswa_id,
                    'status' => 'A',
                    'metode' => 'manual',
                    'waktu_presensi' => null,
                    'catatan' => $catatan,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                $createdAlfa = DB::table('presensi')->insertOrIgnore($rows);
            }
        }

        return [
            'closed' => true,
            'created_alfa' => $createdAlfa,
            'sesi' => $locked->fresh(),
        ];
    }
}
