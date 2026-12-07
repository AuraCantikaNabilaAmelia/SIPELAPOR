<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class StatusRekapBerubah extends Notification
{
    public function __construct(
        private string $pesan,
        private string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['pesan' => $this->pesan, 'url' => $this->url];
    }
}
