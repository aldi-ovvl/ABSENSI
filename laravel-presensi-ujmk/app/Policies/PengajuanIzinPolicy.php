<?php

namespace App\Policies;

use App\Models\PengajuanIzin;
use App\Models\User;

class PengajuanIzinPolicy
{
    public function viewAny(User $user): bool
    {
        return ($user->isMahasiswa() && $user->mahasiswa !== null)
            || ($user->isDosen() && $user->dosen !== null);
    }

    public function view(User $user, PengajuanIzin $pengajuan): bool
    {
        if ($user->isMahasiswa() && $user->mahasiswa !== null) {
            return (int) $pengajuan->mahasiswa_id === (int) $user->mahasiswa->id;
        }

        if ($user->isDosen() && $user->dosen !== null) {
            return $this->isOwningDosen($user, $pengajuan);
        }

        return false;
    }

    public function viewEvidence(User $user, PengajuanIzin $pengajuan): bool
    {
        return $this->view($user, $pengajuan);
    }

    public function review(User $user, PengajuanIzin $pengajuan): bool
    {
        return $this->isOwningDosen($user, $pengajuan);
    }

    private function isOwningDosen(User $user, PengajuanIzin $pengajuan): bool
    {
        if (! $user->isDosen() || $user->dosen === null) {
            return false;
        }

        $dosenId = (int) $user->dosen->id;

        $kmk = $pengajuan->kelasMataKuliah
            ?? $pengajuan->sesi?->jadwal?->kelasMataKuliah;

        if (! $kmk || (int) $kmk->dosen_id !== $dosenId) {
            return false;
        }

        if ($pengajuan->sesi && (int) $pengajuan->sesi->dosen_id !== $dosenId) {
            return false;
        }

        return true;
    }
}
