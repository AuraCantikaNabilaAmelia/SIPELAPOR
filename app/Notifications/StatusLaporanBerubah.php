<?php

namespace App\Notifications;

use App\Models\LaporanBulanan;
use Illuminate\Notifications\Notification;

class StatusLaporanBerubah extends Notification
{
    public function __construct(
        private LaporanBulanan $laporan,
        private string $pesan,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'laporan_bulanan_id' => $this->laporan->id,
            'status' => $this->laporan->status,
            'pesan' => $this->pesan,
            'url' => route('laporan.show', $this->laporan->id),
        ];
    }
}
