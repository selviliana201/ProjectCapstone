<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Notifications\Notification;

class LeaveRequestDecidedNotification extends Notification
{
    public function __construct(public LeaveRequest $leaveRequest)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $isApproved = $this->leaveRequest->status === 'approved';
        $typeName = $this->leaveRequest->leaveType->name ?? 'Cuti';
        $start = $this->leaveRequest->start_date?->translatedFormat('d M Y') ?? '-';
        $end = $this->leaveRequest->end_date?->translatedFormat('d M Y') ?? '-';

        $defaultMsg = $isApproved
            ? "Pengajuan {$typeName} ({$start} - {$end}) telah disetujui dan saldo cuti diperbarui."
            : "Pengajuan {$typeName} ({$start} - {$end}) ditolak oleh administrator.";

        $message = $this->leaveRequest->admin_note
            ? "{$defaultMsg} Catatan: {$this->leaveRequest->admin_note}"
            : $defaultMsg;

        return [
            'title' => $isApproved ? 'Pengajuan Cuti Disetujui' : 'Pengajuan Cuti Ditolak',
            'message' => $message,
            'url' => route('pegawai.pengajuan.riwayat'),
        ];
    }
}
