<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ShiftScheduleAssignedNotification extends Notification
{
    public function __construct(
        public string $shiftName,
        public string $dateLabel,
        public bool $isUpdate = false
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->isUpdate ? 'Jadwal Shift Diperbarui' : 'Jadwal Shift Ditetapkan',
            'message' => "Jadwal shift Anda pada {$this->dateLabel} ditetapkan ke Shift {$this->shiftName}.",
            'url' => route('pegawai.jadwal-shift.index'),
        ];
    }
}
