<?php

namespace App\Notifications;

use App\Models\ShiftRequest;
use Illuminate\Notifications\Notification;

class ShiftRequestSubmittedNotification extends Notification
{
    public function __construct(public ShiftRequest $shiftRequest)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $employeeName = $this->shiftRequest->employee->name ?? 'Pegawai';
        $from = $this->shiftRequest->fromShift->name ?? '-';
        $to = $this->shiftRequest->toShift->name ?? '-';
        $date = $this->shiftRequest->request_date?->translatedFormat('d M Y') ?? '-';

        return [
            'title' => 'Pengajuan Pertukaran Shift Baru',
            'message' => "{$employeeName} mengajukan pertukaran shift {$from} ke {$to} untuk tanggal {$date}.",
            'url' => route('admin.shift-requests.index'),
        ];
    }
}
