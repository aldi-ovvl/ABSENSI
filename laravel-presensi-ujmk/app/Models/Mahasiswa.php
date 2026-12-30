<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mahasiswa extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'mahasiswa';

    protected $fillable = [
        'user_id',
        'program_studi_id',
        'kelas_id',
        'nim',
        'nama_lengkap',
        'email',
        'no_hp',
        'angkatan',
        'semester',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'semester' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'program_studi_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function pesertaKelas(): HasMany
    {
        return $this->hasMany(PesertaKelas::class, 'mahasiswa_id');
    }

    public function kelasMataKuliah(): BelongsToMany
    {
        return $this->belongsToMany(
            KelasMataKuliah::class,
            'peserta_kelas',
            'mahasiswa_id',
            'kelas_mata_kuliah_id'
        )
            ->wherePivotIn('status', ['aktif', 'mengulang'])
            ->withPivot(['status', 'tanggal_daftar'])
            ->withTimestamps();
    }

    public function semuaKelasMataKuliah(): BelongsToMany
    {
        return $this->belongsToMany(
            KelasMataKuliah::class,
            'peserta_kelas',
            'mahasiswa_id',
            'kelas_mata_kuliah_id'
        )
            ->withPivot(['status', 'tanggal_daftar'])
            ->withTimestamps();
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'mahasiswa_id');
    }

    public function pengajuanIzin(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'mahasiswa_id');
    }
}
