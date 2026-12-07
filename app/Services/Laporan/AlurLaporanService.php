<?php

namespace App\Services\Laporan;

use App\Models\LaporanBulanan;
use App\Models\LaporanStatusLog;
use App\Models\User;
use App\Notifications\StatusLaporanBerubah;
use App\Services\Pegawai\DeteksiPerubahanService;
use App\Services\Pegawai\TerapkanPerubahanKeMasterService;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Semua perpindahan status laporan_bulanan:
 * draft → diajukan_ke_ks → dikirim → divalidasi, dan pengembalian ke draft
 * (dari diajukan_ke_ks oleh KS atau dari dikirim oleh Korwil).
 * Siapa yang boleh memanggil dicek di LaporanBulananPolicy; status dicek di sini.
 */
class AlurLaporanService
{
    private const LABEL_STATUS = [
        'draft' => 'Draft',
        'diajukan_ke_ks' => 'Diajukan ke KS',
        'dikirim' => 'Dikirim',
        'divalidasi' => 'Divalidasi',
    ];

    public function __construct(
        private DeteksiPerubahanService $deteksi,
        private TerapkanPerubahanKeMasterService $terapkan,
    ) {}

    public function hambatanAjukan(LaporanBulanan $laporan): ?string
    {
        $laporanLalu = $laporan->laporanSebelumnya();

        if ($laporanLalu?->isDraft()) {
            return "Laporan belum bisa diajukan: laporan periode {$laporanLalu->periode->label()} masih draft. Selesaikan dan ajukan laporan bulan itu terlebih dahulu.";
        }

        $belum = $laporan->pegawai()->where('is_dikonfirmasi', false)->count();

        return $belum > 0 ? "Laporan belum bisa diajukan: {$belum} pegawai belum dikonfirmasi statusnya." : null;
    }

    public function hambatanValidasi(LaporanBulanan $laporan): ?string
    {
        $laporanLalu = $laporan->laporanSebelumnya();

        return $laporanLalu && $laporanLalu->status !== 'divalidasi'
            ? "Laporan belum bisa divalidasi: laporan periode {$laporanLalu->periode->label()} di sekolah ini belum divalidasi. Validasi sesuai urutan bulan."
            : null;
    }

    public function ajukan(LaporanBulanan $laporan, User $oleh): void
    {
        $this->harusBerstatus($laporan, 'draft', 'diajukan');
        $this->tolakJikaAda($this->hambatanAjukan($laporan));

        DB::transaction(function () use ($laporan, $oleh) {
            $this->deteksi->simpanUntukLaporan($laporan);
            $this->pindah($laporan, 'diajukan_ke_ks', $oleh, null, [
                'diajukan_pada' => now(),
                'catatan_pengembalian' => null,
            ]);
        });

        $this->kabari($this->kepalaSekolah($laporan), $laporan, 'diajukan operator dan menunggu persetujuan Anda.');
    }

    public function setujui(LaporanBulanan $laporan, User $oleh): void
    {
        $this->harusBerstatus($laporan, 'diajukan_ke_ks', 'disetujui');

        $this->pindah($laporan, 'dikirim', $oleh, null, ['dikirim_pada' => now()]);

        $this->kabari(
            $this->operatorKorwil()->merge($this->operatorSekolah($laporan)),
            $laporan,
            'disetujui Kepala Sekolah dan dikirim ke Korwil.'
        );
    }

    public function validasi(LaporanBulanan $laporan, User $oleh): void
    {
        $this->harusBerstatus($laporan, 'dikirim', 'divalidasi');
        $this->tolakJikaAda($this->hambatanValidasi($laporan));

        DB::transaction(function () use ($laporan, $oleh) {
            $this->deteksi->simpanUntukLaporan($laporan);
            $this->terapkan->terapkanUntukLaporan($laporan);
            $this->pindah($laporan, 'divalidasi', $oleh, null, ['divalidasi_pada' => now()]);
        });

        $this->kabari(
            $this->operatorSekolah($laporan)->merge($this->kepalaSekolah($laporan)),
            $laporan,
            'telah divalidasi Korwil.'
        );
    }

    public function kembalikanOlehKepalaSekolah(LaporanBulanan $laporan, User $oleh, ?string $catatan): void
    {
        $this->harusBerstatus($laporan, 'diajukan_ke_ks', 'dikembalikan');
        $this->kembalikan($laporan, $oleh, $catatan);

        $this->kabari($this->operatorSekolah($laporan), $laporan, "dikembalikan oleh Kepala Sekolah: {$catatan}");
    }

    public function kembalikanOlehKorwil(LaporanBulanan $laporan, User $oleh, ?string $catatan): void
    {
        $this->harusBerstatus($laporan, 'dikirim', 'dikembalikan');
        $this->kembalikan($laporan, $oleh, $catatan);

        $this->kabari(
            $this->operatorSekolah($laporan)->merge($this->kepalaSekolah($laporan)),
            $laporan,
            "dikembalikan oleh Korwil: {$catatan}"
        );
    }

    private function kembalikan(LaporanBulanan $laporan, User $oleh, ?string $catatan): void
    {
        if (blank($catatan)) {
            throw new DomainException('Catatan pengembalian wajib diisi.');
        }

        $this->pindah($laporan, 'draft', $oleh, $catatan, ['catatan_pengembalian' => $catatan]);
    }

    private function pindah(LaporanBulanan $laporan, string $ke, User $oleh, ?string $catatan, array $atributLain): void
    {
        $dari = $laporan->status;

        $laporan->update(['status' => $ke] + $atributLain);

        LaporanStatusLog::create([
            'laporan_bulanan_id' => $laporan->id,
            'status_dari' => $dari,
            'status_ke' => $ke,
            'catatan' => $catatan,
            'oleh' => $oleh->id,
        ]);
    }

    private function harusBerstatus(LaporanBulanan $laporan, string $status, string $aksi): void
    {
        $laporan->refresh();

        if ($laporan->status !== $status) {
            $label = self::LABEL_STATUS[$laporan->status] ?? $laporan->status;

            throw new DomainException("Laporan berstatus {$label} sehingga tidak bisa {$aksi}.");
        }
    }

    private function tolakJikaAda(?string $hambatan): void
    {
        if ($hambatan) {
            throw new DomainException($hambatan);
        }
    }

    private function kabari(Collection $penerima, LaporanBulanan $laporan, string $akhirPesan): void
    {
        $pesan = "Laporan {$laporan->sekolah->nama} {$laporan->periode->label()} {$akhirPesan}";

        Notification::send($penerima->unique('id'), new StatusLaporanBerubah($laporan, $pesan));
    }

    private function operatorSekolah(LaporanBulanan $laporan): Collection
    {
        return User::role('operator_sekolah')->where('sekolah_id', $laporan->sekolah_id)->get();
    }

    private function kepalaSekolah(LaporanBulanan $laporan): Collection
    {
        return User::role('kepala_sekolah')
            ->where(fn ($q) => $q->where('sekolah_id', $laporan->sekolah_id)
                ->orWhereHas('sekolahTerkait', fn ($qq) => $qq->where('sekolah.id', $laporan->sekolah_id)))
            ->get();
    }

    private function operatorKorwil(): Collection
    {
        return User::role('operator_korwil')->get();
    }
}
