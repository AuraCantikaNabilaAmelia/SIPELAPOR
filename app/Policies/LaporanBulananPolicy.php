<?php

namespace App\Policies;

use App\Models\LaporanBulanan;
use App\Models\User;

class LaporanBulananPolicy
{
    public function view(User $user, LaporanBulanan $laporan): bool
    {
        if ($user->hasAnyRole(['admin', 'operator_korwil', 'korwilcam'])) {
            return true;
        }

        return $user->sekolahList()->contains('id', $laporan->sekolah_id);
    }

    /**
     * Hanya operator_sekolah, untuk sekolahnya sendiri, dan laporan masih draft.
     */
    public function update(User $user, LaporanBulanan $laporan): bool
    {
        return $this->operatorSekolahnya($user, $laporan) && $laporan->isDraft();
    }

    // Ability alur persetujuan hanya mengatur SIAPA; status dicek di AlurLaporanService.
    public function ajukan(User $user, LaporanBulanan $laporan): bool
    {
        return $this->operatorSekolahnya($user, $laporan);
    }

    public function tinjauKepalaSekolah(User $user, LaporanBulanan $laporan): bool
    {
        return $user->hasRole('kepala_sekolah') && $user->sekolahList()->contains('id', $laporan->sekolah_id);
    }

    public function tinjauKorwil(User $user, LaporanBulanan $laporan): bool
    {
        return $user->hasRole('operator_korwil');
    }

    private function operatorSekolahnya(User $user, LaporanBulanan $laporan): bool
    {
        return $user->hasRole('operator_sekolah') && $user->sekolahList()->contains('id', $laporan->sekolah_id);
    }
}
