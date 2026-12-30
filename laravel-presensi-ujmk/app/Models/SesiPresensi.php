<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SesiPresensi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sesi_presensi';

    protected $fillable = [
        'jadwal_perkuliahan_id',
        'dosen_id',
        'pertemuan_ke',
        'tanggal',
        'kode_sesi',
        'materi',
        'waktu_buka',
        'waktu_tutup',
        'status',
        'wajib_gps',
        'latitude_sesi',
        'longitude_sesi',
        'radius_meter',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'pertemuan_ke' => 'integer',
            'tanggal' => 'date',
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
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

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'sesi_presensi_id');
    }

    public function pengajuanIzin(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'sesi_presensi_id');
    }
}
