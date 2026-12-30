<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\ShiftRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RequestHistoryController extends Controller
{
    /**
     * KF-10 / UC-10: Riwayat & status pengajuan shift serta cuti milik pegawai.
     */
    public function index(Request $request)
    {
        $employee = $request->user()->employee;

        $type = (string) $request->input('type', ''); // '' | 'shift' | 'cuti'
        $status = (string) $request->input('status', '');
        $startDate = (string) $request->input('start_date', '');
        $endDate = (string) $request->input('end_date', '');

        $items = collect();

        if ($employee) {
            if ($type === '' || $type === 'shift') {
                $shiftQuery = ShiftRequest::query()
                    ->with(['fromShift:id,name,start_time,end_time', 'toShift:id,name,start_time,end_time', 'decidedBy:id,name'])
                    ->where('employee_id', $employee->id);

                if ($status !== '') {
                    $shiftQuery->where('status', $status);
                }
                if ($startDate !== '') {
                    $shiftQuery->whereDate('request_date', '>=', $startDate);
                }
                if ($endDate !== '') {
                    $shiftQuery->whereDate('request_date', '<=', $endDate);
                }

                foreach ($shiftQuery->latest()->get() as $req) {
                    $items->push([
                        'uid' => "shift-{$req->id}",
                        'id' => $req->id,
                        'type' => 'shift',
                        'type_label' => 'Pertukaran Shift',
                        'title' => "Shift {$req->fromShift?->name} → Shift {$req->toShift?->name}",
                        'date_label' => $req->request_date->translatedFormat('d M Y'),
                        'detail_meta' => $req->fromShift && $req->toShift
                            ? "{$req->fromShift->start_time}-{$req->fromShift->end_time} → {$req->toShift->start_time}-{$req->toShift->end_time}"
                            : null,
                        'reason' => $req->reason,
                        'status' => $req->status,
                        'admin_note' => $req->admin_note,
                        'decided_by' => $req->decidedBy?->name,
                        'decided_at' => $req->decided_at?->translatedFormat('d M Y H:i'),
                        'attachment_url' => null,
                        'created_at' => $req->created_at?->toIso8601String(),
                        'created_at_label' => $req->created_at?->translatedFormat('d M Y H:i'),
                    ]);
                }
            }

            if ($type === '' || $type === 'cuti') {
                $leaveQuery = LeaveRequest::query()
                    ->with(['leaveType:id,name', 'decidedBy:id,name'])
                    ->where('employee_id', $employee->id);

                if ($status !== '') {
                    $leaveQuery->where('status', $status);
                }
                if ($startDate !== '') {
                    $leaveQuery->whereDate('end_date', '>=', $startDate);
                }
                if ($endDate !== '') {
                    $leaveQuery->whereDate('start_date', '<=', $endDate);
                }

                foreach ($leaveQuery->latest()->get() as $req) {
                    $range = $req->start_date->isSameDay($req->end_date)
                        ? $req->start_date->translatedFormat('d M Y')
                        : $req->start_date->translatedFormat('d M Y') . ' - ' . $req->end_date->translatedFormat('d M Y');

                    $items->push([
                        'uid' => "cuti-{$req->id}",
                        'id' => $req->id,
                        'type' => 'cuti',
                        'type_label' => 'Pengajuan Cuti',
                        'title' => $req->leaveType?->name ?? 'Cuti',
                        'date_label' => $range,
                        'detail_meta' => "{$req->total_days} hari",
                        'reason' => $req->reason,
                        'status' => $req->status,
                        'admin_note' => $req->admin_note,
                        'decided_by' => $req->decidedBy?->name,
                        'decided_at' => $req->decided_at?->translatedFormat('d M Y H:i'),
                        'attachment_url' => $req->attachment_path ? route('leave-requests.attachment', $req->id) : null,
                        'created_at' => $req->created_at?->toIso8601String(),
                        'created_at_label' => $req->created_at?->translatedFormat('d M Y H:i'),
                    ]);
                }
            }
        }

        $sorted = $items->sortByDesc('created_at')->values();

        return Inertia::render('Auth/pegawai/RiwayatPengajuan', [
            'items' => $sorted,
            'filters' => [
                'type' => $type,
                'status' => $status,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }
}
