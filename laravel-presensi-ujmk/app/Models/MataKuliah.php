<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MataKuliah extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'mata_kuliah';

    protected $fillable = [
        'program_studi_id',
        'kode',
        'nama',
        'sks',
        'semester_rekomendasi',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'semester_rekomendasi' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'program_studi_id');
    }

    public function penugasanKelas(): HasMany
    {
        return $this->hasMany(KelasMataKuliah::class, 'mata_kuliah_id');
    }
}
