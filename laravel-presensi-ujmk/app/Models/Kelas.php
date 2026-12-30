<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kelas extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kelas';

    protected $fillable = [
        'program_studi_id',
        'kode',
        'nama',
        'angkatan',
        'semester_aktif',
        'tahun_ajaran',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'semester_aktif' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'program_studi_id');
    }

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'kelas_id');
    }

    public function penugasanMataKuliah(): HasMany
    {
        return $this->hasMany(KelasMataKuliah::class, 'kelas_id');
    }
}
