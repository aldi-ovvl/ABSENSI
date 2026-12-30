<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class KelasMataKuliah extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kelas_mata_kuliah';

    protected $fillable = [
        'kelas_id',
        'mata_kuliah_id',
        'dosen_id',
        'tahun_ajaran',
        'semester',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'mata_kuliah_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaKelas::class, 'kelas_mata_kuliah_id');
    }

    public function mahasiswa(): BelongsToMany
    {
        return $this->belongsToMany(
            Mahasiswa::class,
            'peserta_kelas',
            'kelas_mata_kuliah_id',
            'mahasiswa_id'
        )
            ->wherePivotIn('status', ['aktif', 'mengulang'])
            ->withPivot(['status', 'tanggal_daftar'])
            ->withTimestamps();
    }

    public function semuaMahasiswa(): BelongsToMany
    {
        return $this->belongsToMany(
            Mahasiswa::class,
            'peserta_kelas',
            'kelas_mata_kuliah_id',
            'mahasiswa_id'
        )
            ->withPivot(['status', 'tanggal_daftar'])
            ->withTimestamps();
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPerkuliahan::class, 'kelas_mata_kuliah_id');
    }

    public function sesiPresensi(): HasManyThrough
    {
        return $this->hasManyThrough(
            SesiPresensi::class,
            JadwalPerkuliahan::class,
            'kelas_mata_kuliah_id',
            'jadwal_perkuliahan_id'
        );
    }

    public function hasSesiPresensi(): bool
    {
        $jadwalIds = $this->jadwal()->withTrashed()->select('id');

        return SesiPresensi::withTrashed()
            ->whereIn('jadwal_perkuliahan_id', $jadwalIds)
            ->exists();
    }

    public function pengajuanIzin(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'kelas_mata_kuliah_id');
    }
}
