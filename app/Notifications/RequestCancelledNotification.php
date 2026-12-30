<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class RequestCancelledNotification extends Notification
{
    public function __construct(
        public string $employeeName,
        public string $requestCategory,
        public string $detail,
        public string $url
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => "Pengajuan {$this->requestCategory} Dibatalkan",
            'message' => "{$this->employeeName} membatalkan pengajuan {$this->requestCategory} ({$this->detail}).",
            'url' => $this->url,
        ];
    }
}
