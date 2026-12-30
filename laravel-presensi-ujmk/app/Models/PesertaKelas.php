<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesertaKelas extends Model
{
    use HasFactory;

    protected $table = 'peserta_kelas';

    protected $fillable = [
        'kelas_mata_kuliah_id',
        'mahasiswa_id',
        'status',
        'tanggal_daftar',
        'waktu_daftar',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_daftar' => 'date',
            'waktu_daftar' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PesertaKelas $peserta): void {
            if ($peserta->tanggal_daftar === null && $peserta->waktu_daftar === null) {
                $now = now();
                $peserta->tanggal_daftar = $now->toDateString();
                $peserta->waktu_daftar = $now;
            }
        });
    }

    /**
     * Waktu efektif pendaftaran peserta untuk menentukan kewajiban presensi sesi.
     */
    public function effectiveEnrolledAt(): Carbon
    {
        if ($this->waktu_daftar !== null) {
            return $this->waktu_daftar->copy();
        }

        if ($this->tanggal_daftar !== null) {
            return $this->tanggal_daftar->copy()->startOfDay();
        }

        if ($this->created_at !== null) {
            return $this->created_at->copy();
        }

        return Carbon::createFromTimestamp(0);
    }

    /**
     * Periksa apakah peserta berstatus aktif/mengulang dan sudah terdaftar sebelum/saat sesi dimulai.
     */
    public function isEligibleForSession(SesiPresensi $sesi): bool
    {
        if (! in_array($this->status, ['aktif', 'mengulang'], true)) {
            return false;
        }

        $sessionStart = $sesi->waktu_buka ?? $sesi->tanggal?->copy()->startOfDay();
        if (! $sessionStart) {
            return false;
        }

        return $sessionStart->greaterThanOrEqualTo($this->effectiveEnrolledAt());
    }

    public function kelasMataKuliah(): BelongsTo
    {
        return $this->belongsTo(KelasMataKuliah::class, 'kelas_mata_kuliah_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'mahasiswa_id');
    }
}
