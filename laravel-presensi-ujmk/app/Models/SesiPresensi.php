<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class SesiPresensi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sesi_presensi';

    protected $fillable = [
        'jadwal_perkuliahan_id',
        'kelas_id',
        'dosen_id',
        'pertemuan_ke',
        'tanggal',
        'kode_sesi',
        'kode_sesi_hash',
        'kode_sesi_encrypted',
        'materi',
        'waktu_buka',
        'waktu_tutup',
        'waktu_ditutup_aktual',
        'ditutup_otomatis',
        'ditutup_oleh',
        'status',
        'wajib_gps',
        'latitude_sesi',
        'longitude_sesi',
        'radius_meter',
        'catatan',
    ];

    protected $hidden = [
        'kode_sesi_hash',
        'kode_sesi_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'pertemuan_ke' => 'integer',
            'tanggal' => 'date',
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'waktu_ditutup_aktual' => 'datetime',
            'ditutup_otomatis' => 'boolean',
            'wajib_gps' => 'boolean',
            'latitude_sesi' => 'decimal:7',
            'longitude_sesi' => 'decimal:7',
            'radius_meter' => 'integer',
        ];
    }

    public function isOpen(): bool
    {
        if ($this->status !== 'dibuka' || ! $this->waktu_buka || ! $this->waktu_tutup) {
            return false;
        }

        return now()->betweenIncluded($this->waktu_buka, $this->waktu_tutup);
    }

    public function isExpired(): bool
    {
        if (! $this->waktu_tutup) {
            return false;
        }

        return now()->greaterThan($this->waktu_tutup);
    }

    /**
     * Mengembalikan kode presensi aktif hanya untuk tampilan Dosen pemilik saat sesi masih dibuka.
     */
    public function activeDisplayCode(): ?string
    {
        if (! $this->isOpen()) {
            return null;
        }

        if (! empty($this->kode_sesi_encrypted)) {
            try {
                return Crypt::decryptString($this->kode_sesi_encrypted);
            } catch (Throwable) {
                return null;
            }
        }

        return $this->kode_sesi ?: null;
    }

    public function scopeOpen(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('status', 'dibuka')
            ->whereNotNull('waktu_buka')
            ->whereNotNull('waktu_tutup')
            ->where('waktu_buka', '<=', $now)
            ->where('waktu_tutup', '>=', $now);
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPerkuliahan::class, 'jadwal_perkuliahan_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }

    public function penutup(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'sesi_presensi_id');
    }

    public function perpanjanganLogs(): HasMany
    {
        return $this->hasMany(SesiPerpanjanganLog::class, 'sesi_presensi_id');
    }

    public function koreksiLogs(): HasMany
    {
        return $this->hasMany(PresensiKoreksiLog::class, 'sesi_presensi_id');
    }

    public function pengajuanIzin(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'sesi_presensi_id');
    }
}
