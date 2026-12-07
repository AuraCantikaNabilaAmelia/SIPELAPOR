<?php

namespace App\Services\Mekanisme;

use App\Models\Periode;
use App\Models\RekapMekanisme;
use App\Models\User;
use App\Notifications\StatusRekapBerubah;
use DomainException;
use Illuminate\Support\Facades\Notification;

/**
 * draft → menunggu_persetujuan → disetujui, atau dikembalikan Korwilcam (→ draft).
 * Peran dibatasi oleh middleware rute; status dicek di sini.
 */
class AlurRekapService
{
    public function __construct(private GenerateRekapService $generate) {}

    public function generate(Periode $periode, User $oleh): RekapMekanisme
    {
        return $this->generate->generate($periode, $oleh);
    }

    public function konfirmasiKetidakseimbangan(RekapMekanisme $rekap, User $oleh): void
    {
        $this->harusDraft($rekap);

        $rekap->update(['ketidakseimbangan_dikonfirmasi_oleh' => $oleh->id, 'ketidakseimbangan_dikonfirmasi_pada' => now()]);
    }

    public function hambatanAjukan(RekapMekanisme $rekap): ?string
    {
        return match (true) {
            ! $rekap->isDraft() => 'Rekap sudah diajukan.',
            ! $rekap->digenerate_pada => 'Rekap belum digenerate.',
            $this->generate->cekKeseimbangan($rekap) && ! $rekap->ketidakseimbangan_dikonfirmasi_pada
                => 'Rekap belum bisa diajukan: Perkembangan tidak seimbang dengan Rekap ASN. Periksa selisihnya lalu konfirmasi dulu.',
            default => null,
        };
    }

    public function ajukan(RekapMekanisme $rekap, User $oleh): void
    {
        if ($hambatan = $this->hambatanAjukan($rekap)) {
            throw new DomainException($hambatan);
        }

        $rekap->update(['status' => 'menunggu_persetujuan', 'diajukan_pada' => now(), 'catatan' => null]);

        $this->kabari('korwilcam', $rekap, 'diajukan dan menunggu persetujuan Anda.');
    }

    public function setujui(RekapMekanisme $rekap, User $oleh): void
    {
        $this->harusMenunggu($rekap);

        $rekap->update(['status' => 'disetujui', 'disetujui_oleh' => $oleh->id, 'disetujui_pada' => now()]);

        $this->kabari('operator_korwil', $rekap, 'disetujui Korwilcam dan siap diekspor.');
    }

    public function kembalikan(RekapMekanisme $rekap, User $oleh, ?string $catatan): void
    {
        $this->harusMenunggu($rekap);

        if (blank($catatan)) {
            throw new DomainException('Catatan pengembalian wajib diisi.');
        }

        $rekap->update(['status' => 'draft', 'catatan' => $catatan, 'diajukan_pada' => null]);

        $this->kabari('operator_korwil', $rekap, "dikembalikan Korwilcam: {$catatan}");
    }

    public function harusDraft(RekapMekanisme $rekap): void
    {
        if (! $rekap->isDraft()) {
            throw new DomainException('Rekap sudah diajukan ke Korwilcam sehingga tidak bisa diubah.');
        }
    }

    private function harusMenunggu(RekapMekanisme $rekap): void
    {
        if ($rekap->status !== 'menunggu_persetujuan') {
            throw new DomainException('Rekap ini tidak sedang menunggu persetujuan.');
        }
    }

    private function kabari(string $peran, RekapMekanisme $rekap, string $akhirPesan): void
    {
        $rute = $peran === 'korwilcam' ? 'korwilcam.rekap-mekanisme' : 'korwil.rekap-mekanisme';

        Notification::send(
            User::role($peran)->get(),
            new StatusRekapBerubah(
                "Rekap Mekanisme {$rekap->periode->label()} {$akhirPesan}",
                route($rute, ['periode_id' => $rekap->periode_id])
            )
        );
    }
}
