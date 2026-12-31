<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PengajuanIzin extends Model
{
    use HasFactory, SoftDeletes;

    public const JENIS_IZIN = 'izin';

    public const JENIS_SAKIT = 'sakit';

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const MAX_BUKTI_KB = 2048;

    public const JENIS_LABELS = [
        self::JENIS_IZIN => 'Izin',
        self::JENIS_SAKIT => 'Sakit',
    ];

    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU => 'Menunggu',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $table = 'pengajuan_izin';

    protected $fillable = [
        'mahasiswa_id',
        'sesi_presensi_id',
        'kelas_mata_kuliah_id',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'alasan',
        'bukti_path',
        'bukti_disk',
        'bukti_nama_asli',
        'bukti_mime',
        'bukti_ukuran_kb',
        'status',
        'active_lock_key',
        'ditinjau_oleh',
        'ditinjau_pada',
        'catatan_peninjau',
    ];

    protected $hidden = [
        'bukti_path',
        'bukti_disk',
        'active_lock_key',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'ditinjau_pada' => 'datetime',
            'bukti_ukuran_kb' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (PengajuanIzin $pengajuan): void {
            if ($pengajuan->active_lock_key !== null) {
                $pengajuan->forceFill(['active_lock_key' => null])->saveQuietly();
            }
        });
    }

    public static function buildActiveLockKey(int $sesiPresensiId, int $mahasiswaId): string
    {
        return "{$sesiPresensiId}:{$mahasiswaId}";
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS_LABELS[$this->jenis] ?? ucfirst((string) $this->jenis);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getTargetStatusAttribute(): string
    {
        return $this->jenis === self::JENIS_SAKIT ? 'S' : 'I';
    }

    public function isMenunggu(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function isDisetujui(): bool
    {
        return $this->status === self::STATUS_DISETUJUI;
    }

    public function isDitolak(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::STATUS_DISETUJUI, self::STATUS_DITOLAK], true);
    }

    public function hasEvidence(): bool
    {
        return ! empty($this->bukti_path);
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'mahasiswa_id');
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiPresensi::class, 'sesi_presensi_id');
    }

    public function kelasMataKuliah(): BelongsTo
    {
        return $this->belongsTo(KelasMataKuliah::class, 'kelas_mata_kuliah_id');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }

    public function koreksiLogs(): HasMany
    {
        return $this->hasMany(PresensiKoreksiLog::class, 'pengajuan_izin_id');
    }
}
