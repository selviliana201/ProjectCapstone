<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Notifications\Notification;

class LeaveRequestSubmittedNotification extends Notification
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
        $employeeName = $this->leaveRequest->employee->name ?? 'Pegawai';
        $typeName = $this->leaveRequest->leaveType->name ?? 'Cuti';
        $start = $this->leaveRequest->start_date?->translatedFormat('d M Y') ?? '-';
        $end = $this->leaveRequest->end_date?->translatedFormat('d M Y') ?? '-';

        return [
            'title' => 'Pengajuan Cuti Baru',
            'message' => "{$employeeName} mengajukan {$typeName} ({$start} - {$end}, {$this->leaveRequest->total_days} hari).",
            'url' => route('admin.leave-requests.index'),
        ];
    }
}
