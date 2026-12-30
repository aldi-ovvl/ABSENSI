<?php

namespace App\Policies;

use App\Models\JadwalPerkuliahan;
use App\Models\SesiPresensi;
use App\Models\User;

class SesiPresensiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isDosen() && $user->dosen !== null;
    }

    public function create(User $user): bool
    {
        return $user->isDosen() && $user->dosen !== null;
    }

    public function openForSchedule(User $user, JadwalPerkuliahan $jadwal): bool
    {
        if (! $user->isDosen() || ! $user->dosen) {
            return false;
        }

        $kmk = $jadwal->kelasMataKuliah;

        return $kmk !== null
            && $jadwal->is_active
            && $kmk->is_active
            && (int) $kmk->dosen_id === (int) $user->dosen->id;
    }

    public function view(User $user, SesiPresensi $sesi): bool
    {
        return $this->isOwningDosen($user, $sesi);
    }

    public function extend(User $user, SesiPresensi $sesi): bool
    {
        return $this->isOwningDosen($user, $sesi);
    }

    public function close(User $user, SesiPresensi $sesi): bool
    {
        return $this->isOwningDosen($user, $sesi);
    }

    public function koreksi(User $user, SesiPresensi $sesi): bool
    {
        return $this->isOwningDosen($user, $sesi);
    }

    private function isOwningDosen(User $user, SesiPresensi $sesi): bool
    {
        if (! $user->isDosen() || ! $user->dosen) {
            return false;
        }

        $dosenId = (int) $user->dosen->id;
        $kmkDosenId = $sesi->jadwal?->kelasMataKuliah?->dosen_id;

        if ((int) $sesi->dosen_id !== $dosenId) {
            return false;
        }

        if ($kmkDosenId !== null && (int) $kmkDosenId !== $dosenId) {
            return false;
        }

        return true;
    }
}
