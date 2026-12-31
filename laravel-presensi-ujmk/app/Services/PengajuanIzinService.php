<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PengajuanIzin;
use App\Models\PesertaKelas;
use App\Models\Presensi;
use App\Models\PresensiKoreksiLog;
use App\Models\SesiPresensi;
use App\Models\User;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PengajuanIzinService
{
    public const PRIVATE_DISK = 'private';

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'pdf'];

    public const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'application/pdf',
    ];

    public const MAX_SIZE_BYTES = 2 * 1024 * 1024;

    public function submit(
        Mahasiswa $mahasiswa,
        SesiPresensi $sesi,
        string $jenis,
        string $alasan,
        UploadedFile $bukti
    ): PengajuanIzin {
        if (! in_array($jenis, [PengajuanIzin::JENIS_IZIN, PengajuanIzin::JENIS_SAKIT], true)) {
            throw new DomainException('Jenis pengajuan tidak valid. Pilih Izin atau Sakit.');
        }

        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new DomainException('Alasan pengajuan wajib diisi.');
        }

        $fileMeta = $this->validateEvidence($bukti);
        $storedPath = null;

        try {
            return DB::transaction(function () use ($mahasiswa, $sesi, $jenis, $alasanBersih, $bukti, $fileMeta, &$storedPath): PengajuanIzin {
                $lockedSesi = SesiPresensi::query()
                    ->with(['jadwal.kelasMataKuliah'])
                    ->whereKey($sesi->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $kmk = $lockedSesi->jadwal?->kelasMataKuliah;
                if (! $kmk) {
                    throw new DomainException('Data kelas dan mata kuliah untuk sesi ini tidak ditemukan.');
                }

                if ($lockedSesi->status === 'dibatalkan') {
                    throw new DomainException('Sesi perkuliahan ini telah dibatalkan sehingga pengajuan tidak dapat dilakukan.');
                }

                if (
                    $lockedSesi->status === 'terjadwal'
                    || $lockedSesi->waktu_buka === null
                    || $lockedSesi->waktu_buka->isFuture()
                ) {
                    throw new DomainException('Pengajuan hanya dapat dilakukan untuk sesi perkuliahan yang sedang berlangsung atau sudah berlangsung.');
                }

                $peserta = PesertaKelas::query()
                    ->where('kelas_mata_kuliah_id', $kmk->id)
                    ->where('mahasiswa_id', $mahasiswa->id)
                    ->first();

                if (! $peserta || ! in_array($peserta->status, ['aktif', 'mengulang'], true)) {
                    throw new DomainException('Anda bukan peserta aktif pada kelas untuk sesi perkuliahan ini.');
                }

                if (! $peserta->isEligibleForSession($lockedSesi)) {
                    throw new DomainException('Anda terdaftar di kelas setelah sesi presensi dimulai sehingga tidak dapat mengajukan izin/sakit untuk sesi ini.');
                }

                $lockKey = PengajuanIzin::buildActiveLockKey($lockedSesi->id, $mahasiswa->id);

                $existingActive = PengajuanIzin::query()
                    ->where('sesi_presensi_id', $lockedSesi->id)
                    ->where('mahasiswa_id', $mahasiswa->id)
                    ->whereIn('status', [PengajuanIzin::STATUS_MENUNGGU, PengajuanIzin::STATUS_DISETUJUI])
                    ->lockForUpdate()
                    ->first();

                if ($existingActive) {
                    $statusLabel = $existingActive->status_label;
                    throw new DomainException("Anda sudah memiliki pengajuan berstatus {$statusLabel} untuk sesi perkuliahan ini.");
                }

                $directory = 'pengajuan-izin/'.now()->format('Y/m');
                $randomName = Str::uuid()->toString().'.'.$fileMeta['extension'];
                $storedPath = Storage::disk(self::PRIVATE_DISK)->putFileAs($directory, $bukti, $randomName);

                if (! is_string($storedPath) || $storedPath === '') {
                    throw new DomainException('Gagal menyimpan bukti pendukung secara aman. Silakan coba kembali.');
                }

                try {
                    return PengajuanIzin::query()->create([
                        'mahasiswa_id' => $mahasiswa->id,
                        'sesi_presensi_id' => $lockedSesi->id,
                        'kelas_mata_kuliah_id' => $kmk->id,
                        'jenis' => $jenis,
                        'tanggal_mulai' => $lockedSesi->tanggal?->toDateString() ?? now()->toDateString(),
                        'tanggal_selesai' => $lockedSesi->tanggal?->toDateString() ?? now()->toDateString(),
                        'alasan' => $alasanBersih,
                        'bukti_path' => $storedPath,
                        'bukti_disk' => self::PRIVATE_DISK,
                        'bukti_nama_asli' => $fileMeta['original_name'],
                        'bukti_mime' => $fileMeta['mime'],
                        'bukti_ukuran_kb' => $fileMeta['size_kb'],
                        'status' => PengajuanIzin::STATUS_MENUNGGU,
                        'active_lock_key' => $lockKey,
                    ]);
                } catch (QueryException $e) {
                    if ($this->isUniqueConstraintViolation($e)) {
                        throw new DomainException('Anda sudah memiliki pengajuan aktif untuk sesi perkuliahan ini.');
                    }

                    throw $e;
                }
            });
        } catch (Throwable $e) {
            if (is_string($storedPath) && $storedPath !== '') {
                Storage::disk(self::PRIVATE_DISK)->delete($storedPath);
            }

            throw $e;
        }
    }

    public function approve(
        PengajuanIzin $pengajuan,
        Dosen $dosen,
        User $actor,
        ?string $catatan = null
    ): PengajuanIzin {
        $catatanBersih = trim((string) $catatan);

        return DB::transaction(function () use ($pengajuan, $dosen, $actor, $catatanBersih): PengajuanIzin {
            $locked = PengajuanIzin::query()
                ->with(['sesi.jadwal.kelasMataKuliah', 'kelasMataKuliah', 'mahasiswa'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertDosenOwns($dosen, $locked);

            if (! $locked->isMenunggu()) {
                throw new DomainException('Pengajuan yang sudah diputuskan tidak dapat diputuskan kembali.');
            }

            if (! $locked->sesi_presensi_id) {
                throw new DomainException('Pengajuan ini tidak terhubung dengan sesi presensi tertentu.');
            }

            $lockedSesi = SesiPresensi::query()
                ->with(['jadwal.kelasMataKuliah'])
                ->whereKey($locked->sesi_presensi_id)
                ->lockForUpdate()
                ->firstOrFail();

            $existingPresensi = Presensi::query()
                ->where('sesi_presensi_id', $lockedSesi->id)
                ->where('mahasiswa_id', $locked->mahasiswa_id)
                ->lockForUpdate()
                ->first();

            if ($existingPresensi && $existingPresensi->status === 'H') {
                throw new DomainException('Status presensi mahasiswa sudah Hadir (H). Persetujuan tidak dapat dilakukan karena status Hadir tidak boleh ditimpa menjadi Izin atau Sakit.');
            }

            $now = now();
            $targetStatus = $locked->target_status;
            $statusSebelum = $existingPresensi?->status;
            $metodeSebelum = $existingPresensi?->metode;
            $jenisLabel = $locked->jenis_label;
            $auditAlasan = $catatanBersih !== ''
                ? "Persetujuan {$jenisLabel}: {$catatanBersih}"
                : "Persetujuan pengajuan {$jenisLabel} oleh dosen.";

            if ($existingPresensi) {
                $existingPresensi->update([
                    'status' => $targetStatus,
                    'metode' => 'izin',
                    'dikoreksi_oleh' => $actor->id,
                    'dikoreksi_pada' => $now,
                    'catatan' => $auditAlasan,
                ]);
                $presensi = $existingPresensi->fresh();
            } else {
                $presensi = Presensi::query()->create([
                    'sesi_presensi_id' => $lockedSesi->id,
                    'mahasiswa_id' => $locked->mahasiswa_id,
                    'status' => $targetStatus,
                    'metode' => 'izin',
                    'waktu_presensi' => null,
                    'dikoreksi_oleh' => $actor->id,
                    'dikoreksi_pada' => $now,
                    'catatan' => $auditAlasan,
                ]);
            }

            PresensiKoreksiLog::query()->create([
                'presensi_id' => $presensi->id,
                'sesi_presensi_id' => $lockedSesi->id,
                'mahasiswa_id' => $locked->mahasiswa_id,
                'pengajuan_izin_id' => $locked->id,
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => $targetStatus,
                'metode_sebelum' => $metodeSebelum,
                'metode_sesudah' => 'izin',
                'alasan' => $auditAlasan,
                'dikoreksi_oleh' => $actor->id,
                'dikoreksi_pada' => $now,
            ]);

            $locked->update([
                'status' => PengajuanIzin::STATUS_DISETUJUI,
                'active_lock_key' => PengajuanIzin::buildActiveLockKey($lockedSesi->id, (int) $locked->mahasiswa_id),
                'ditinjau_oleh' => $actor->id,
                'ditinjau_pada' => $now,
                'catatan_peninjau' => $catatanBersih !== '' ? $catatanBersih : null,
            ]);

            return $locked->fresh(['mahasiswa', 'sesi.jadwal.kelasMataKuliah.mataKuliah', 'kelasMataKuliah.kelas', 'peninjau']);
        });
    }

    public function reject(
        PengajuanIzin $pengajuan,
        Dosen $dosen,
        User $actor,
        string $catatan
    ): PengajuanIzin {
        $catatanBersih = trim($catatan);
        if ($catatanBersih === '') {
            throw new DomainException('Catatan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($pengajuan, $dosen, $actor, $catatanBersih): PengajuanIzin {
            $locked = PengajuanIzin::query()
                ->with(['sesi.jadwal.kelasMataKuliah', 'kelasMataKuliah', 'mahasiswa'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertDosenOwns($dosen, $locked);

            if (! $locked->isMenunggu()) {
                throw new DomainException('Pengajuan yang sudah diputuskan tidak dapat diputuskan kembali.');
            }

            $locked->update([
                'status' => PengajuanIzin::STATUS_DITOLAK,
                'active_lock_key' => null,
                'ditinjau_oleh' => $actor->id,
                'ditinjau_pada' => now(),
                'catatan_peninjau' => $catatanBersih,
            ]);

            return $locked->fresh(['mahasiswa', 'sesi.jadwal.kelasMataKuliah.mataKuliah', 'kelasMataKuliah.kelas', 'peninjau']);
        });
    }

    private function assertDosenOwns(Dosen $dosen, PengajuanIzin $pengajuan): void
    {
        $kmk = $pengajuan->kelasMataKuliah
            ?? $pengajuan->sesi?->jadwal?->kelasMataKuliah;

        if (! $kmk || (int) $kmk->dosen_id !== (int) $dosen->id) {
            throw new DomainException('Anda tidak berhak meninjau pengajuan dari kelas dosen lain.');
        }

        if ($pengajuan->sesi && (int) $pengajuan->sesi->dosen_id !== (int) $dosen->id) {
            throw new DomainException('Anda tidak berhak meninjau pengajuan dari sesi dosen lain.');
        }
    }

    /**
     * @return array{extension: string, mime: string, size_kb: int, original_name: string}
     */
    private function validateEvidence(UploadedFile $bukti): array
    {
        if (! $bukti->isValid()) {
            throw new DomainException('File bukti pendukung tidak valid atau gagal diunggah.');
        }

        $sizeBytes = $bukti->getSize();
        if ($sizeBytes === false || $sizeBytes === null || $sizeBytes <= 0) {
            throw new DomainException('File bukti pendukung tidak boleh kosong.');
        }

        if ($sizeBytes > self::MAX_SIZE_BYTES) {
            throw new DomainException('Ukuran file bukti pendukung maksimal 2 MB.');
        }

        $mime = strtolower((string) $bukti->getMimeType());
        $clientExt = strtolower((string) $bukti->getClientOriginalExtension());
        $guessedExt = strtolower((string) $bukti->guessExtension());

        if (! in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
            throw new DomainException('Format file bukti tidak didukung. Gunakan JPG, JPEG, PNG, atau PDF.');
        }

        $safeExt = match ($mime) {
            'image/jpeg' => in_array($clientExt, ['jpg', 'jpeg'], true) ? $clientExt : 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
            default => $guessedExt,
        };

        if (! in_array($safeExt, self::ALLOWED_EXTENSIONS, true)) {
            throw new DomainException('Ekstensi file bukti tidak diizinkan. Gunakan JPG, JPEG, PNG, atau PDF.');
        }

        $rawName = basename((string) $bukti->getClientOriginalName());
        $sanitized = preg_replace('/[^\w.\- ()]/u', '_', $rawName) ?: 'bukti.'.$safeExt;
        $originalName = Str::limit($sanitized, 175, '');

        return [
            'extension' => $safeExt,
            'mime' => $mime,
            'size_kb' => max(1, (int) ceil($sizeBytes / 1024)),
            'original_name' => $originalName,
        ];
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? '');
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000'
            || $sqlState === '23505'
            || $driverCode === 1062
            || $driverCode === 19;
    }
}
