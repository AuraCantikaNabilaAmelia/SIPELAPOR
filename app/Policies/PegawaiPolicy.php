<?php

namespace App\Policies;

use App\Models\Pegawai;
use App\Models\User;

class PegawaiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'operator_korwil']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'operator_korwil']);
    }

    public function view(User $user, Pegawai $pegawai): bool
    {
        return $this->bolehKelola($user, $pegawai);
    }

    public function update(User $user, Pegawai $pegawai): bool
    {
        return $this->bolehKelola($user, $pegawai);
    }

    public function delete(User $user, Pegawai $pegawai): bool
    {
        return $this->bolehKelola($user, $pegawai);
    }

    /**
     * Admin boleh kelola semua unit. Operator_korwil hanya boleh kelola
     * pegawai yang seluruh riwayat jabatannya di unit korwil.
     */
    private function bolehKelola(User $user, Pegawai $pegawai): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('operator_korwil')) {
            return $pegawai->riwayatJabatan()->where('unit', 'sekolah')->doesntExist();
        }

        return false;
    }
}
