<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JadwalPerkuliahan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jadwal_perkuliahan';

    protected $fillable = [
        'kelas_mata_kuliah_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'ruangan',
        'gedung',
        'lokasi_latitude',
        'lokasi_longitude',
        'radius_meter',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'lokasi_latitude' => 'decimal:7',
            'lokasi_longitude' => 'decimal:7',
            'radius_meter' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function kelasMataKuliah(): BelongsTo
    {
        return $this->belongsTo(KelasMataKuliah::class, 'kelas_mata_kuliah_id');
    }

    public function sesiPresensi(): HasMany
    {
        return $this->hasMany(SesiPresensi::class, 'jadwal_perkuliahan_id');
    }

    public function hasSesiPresensi(): bool
    {
        return $this->sesiPresensi()->withTrashed()->exists();
    }
}
