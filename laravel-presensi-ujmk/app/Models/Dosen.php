<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dosen extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'dosen';

    protected $fillable = [
        'user_id',
        'program_studi_id',
        'nidn',
        'nip',
        'nama_lengkap',
        'gelar_depan',
        'gelar_belakang',
        'email',
        'no_hp',
        'status',
    ];

    public function getNamaGelarAttribute(): string
    {
        $depan = $this->gelar_depan ? trim($this->gelar_depan).' ' : '';
        $belakang = $this->gelar_belakang ? ', '.trim($this->gelar_belakang) : '';

        return $depan.$this->nama_lengkap.$belakang;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'program_studi_id');
    }

    public function penugasanMataKuliah(): HasMany
    {
        return $this->hasMany(KelasMataKuliah::class, 'dosen_id');
    }

    public function sesiPresensi(): HasMany
    {
        return $this->hasMany(SesiPresensi::class, 'dosen_id');
    }
}
