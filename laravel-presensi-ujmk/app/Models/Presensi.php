<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Presensi extends Model
{
    use HasFactory;

    protected $table = 'presensi';

    public const STATUS_LABELS = [
        'H' => 'Hadir',
        'I' => 'Izin',
        'S' => 'Sakit',
        'A' => 'Alfa',
    ];

    protected $fillable = [
        'sesi_presensi_id',
        'mahasiswa_id',
        'status',
        'metode',
        'waktu_presensi',
        'latitude',
        'longitude',
        'akurasi_meter',
        'jarak_meter',
        'ip_address',
        'user_agent',
        'dikoreksi_oleh',
        'dikoreksi_pada',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_presensi' => 'datetime',
            'dikoreksi_pada' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'akurasi_meter' => 'decimal:2',
            'jarak_meter' => 'decimal:2',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiPresensi::class, 'sesi_presensi_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'mahasiswa_id');
    }

    public function pengoreksi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikoreksi_oleh');
    }

    public function koreksiLogs(): HasMany
    {
        return $this->hasMany(PresensiKoreksiLog::class, 'presensi_id')->latest('dikoreksi_pada')->latest('id');
    }
}
