<?php

namespace App\Notifications;

use App\Models\ShiftRequest;
use Illuminate\Notifications\Notification;

class ShiftRequestDecidedNotification extends Notification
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
        $isApproved = $this->shiftRequest->status === 'approved';
        $date = $this->shiftRequest->request_date?->translatedFormat('d M Y') ?? '-';
        $to = $this->shiftRequest->toShift->name ?? '-';

        $defaultMsg = $isApproved
            ? "Pertukaran shift tanggal {$date} ke Shift {$to} telah disetujui dan jadwal Anda diperbarui."
            : "Pengajuan pertukaran shift tanggal {$date} ditolak oleh administrator.";

        $message = $this->shiftRequest->admin_note
            ? "{$defaultMsg} Catatan: {$this->shiftRequest->admin_note}"
            : $defaultMsg;

        return [
            'title' => $isApproved ? 'Pertukaran Shift Disetujui' : 'Pertukaran Shift Ditolak',
            'message' => $message,
            'url' => route('pegawai.pengajuan.riwayat'),
        ];
    }
}
