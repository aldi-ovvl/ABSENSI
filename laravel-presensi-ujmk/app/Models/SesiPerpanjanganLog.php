<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SesiPerpanjanganLog extends Model
{
    protected $table = 'sesi_perpanjangan_logs';

    protected $fillable = [
        'sesi_presensi_id',
        'waktu_tutup_sebelum',
        'waktu_tutup_sesudah',
        'tambah_menit',
        'catatan',
        'diperpanjang_oleh',
        'diperpanjang_pada',
    ];

    protected function casts(): array
    {
        return [
            'waktu_tutup_sebelum' => 'datetime',
            'waktu_tutup_sesudah' => 'datetime',
            'tambah_menit' => 'integer',
            'diperpanjang_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Log perpanjangan sesi bersifat permanen dan tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Log perpanjangan sesi bersifat permanen dan tidak boleh dihapus.');
        });
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiPresensi::class, 'sesi_presensi_id');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperpanjang_oleh');
    }
}
