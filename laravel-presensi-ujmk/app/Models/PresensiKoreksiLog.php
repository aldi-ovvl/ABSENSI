<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class PresensiKoreksiLog extends Model
{
    protected $table = 'presensi_koreksi_logs';

    protected $fillable = [
        'presensi_id',
        'sesi_presensi_id',
        'mahasiswa_id',
        'pengajuan_izin_id',
        'status_sebelum',
        'status_sesudah',
        'metode_sebelum',
        'metode_sesudah',
        'alasan',
        'dikoreksi_oleh',
        'dikoreksi_pada',
    ];

    protected function casts(): array
    {
        return [
            'dikoreksi_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Log audit koreksi presensi bersifat permanen dan tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Log audit koreksi presensi bersifat permanen dan tidak boleh dihapus.');
        });
    }

    public function presensi(): BelongsTo
    {
        return $this->belongsTo(Presensi::class, 'presensi_id');
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiPresensi::class, 'sesi_presensi_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'mahasiswa_id');
    }

    public function pengajuanIzin(): BelongsTo
    {
        return $this->belongsTo(PengajuanIzin::class, 'pengajuan_izin_id');
    }

    public function pengoreksi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikoreksi_oleh');
    }
}
