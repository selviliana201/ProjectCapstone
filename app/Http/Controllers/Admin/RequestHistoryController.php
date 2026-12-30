<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ShiftRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RequestHistoryController extends Controller
{
    /**
     * KF-10 / UC-10 & KNF-03: Riwayat seluruh pengajuan (shift & cuti) beserta Audit Log.
     */
    public function index(Request $request)
    {
        $type = (string) $request->input('type', '');
        $status = (string) $request->input('status', '');
        $department = (string) $request->input('department', '');
        $search = trim((string) $request->input('search', ''));
        $startDate = (string) $request->input('start_date', '');
        $endDate = (string) $request->input('end_date', '');

        $items = collect();

        if ($type === '' || $type === 'shift') {
            $shiftQuery = ShiftRequest::query()
                ->with([
                    'employee:id,nip,name,department',
                    'fromShift:id,name,start_time,end_time',
                    'toShift:id,name,start_time,end_time',
                    'decidedBy:id,name',
                ]);

            if ($status !== '') {
                $shiftQuery->where('status', $status);
            }
            if ($department !== '') {
                $shiftQuery->whereHas('employee', fn ($q) => $q->where('department', $department));
            }
            if ($search !== '') {
                $shiftQuery->whereHas('employee', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%"));
            }
            if ($startDate !== '') {
                $shiftQuery->whereDate('request_date', '>=', $startDate);
            }
            if ($endDate !== '') {
                $shiftQuery->whereDate('request_date', '<=', $endDate);
            }

            foreach ($shiftQuery->latest()->limit(200)->get() as $req) {
                $items->push([
                    'uid' => "shift-{$req->id}",
                    'type' => 'shift',
                    'type_label' => 'Pertukaran Shift',
                    'employee_name' => $req->employee?->name ?? '-',
                    'employee_nip' => $req->employee?->nip ?? '-',
                    'department' => $req->employee?->department ?? '-',
                    'title' => "Shift {$req->fromShift?->name} → Shift {$req->toShift?->name}",
                    'date_label' => $req->request_date->translatedFormat('d M Y'),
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
                ->with([
                    'employee:id,nip,name,department',
                    'leaveType:id,name',
                    'decidedBy:id,name',
                ]);

            if ($status !== '') {
                $leaveQuery->where('status', $status);
            }
            if ($department !== '') {
                $leaveQuery->whereHas('employee', fn ($q) => $q->where('department', $department));
            }
            if ($search !== '') {
                $leaveQuery->whereHas('employee', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%"));
            }
            if ($startDate !== '') {
                $leaveQuery->whereDate('end_date', '>=', $startDate);
            }
            if ($endDate !== '') {
                $leaveQuery->whereDate('start_date', '<=', $endDate);
            }

            foreach ($leaveQuery->latest()->limit(200)->get() as $req) {
                $range = $req->start_date->isSameDay($req->end_date)
                    ? $req->start_date->translatedFormat('d M Y')
                    : $req->start_date->translatedFormat('d M Y') . ' - ' . $req->end_date->translatedFormat('d M Y');

                $items->push([
                    'uid' => "cuti-{$req->id}",
                    'type' => 'cuti',
                    'type_label' => 'Pengajuan Cuti',
                    'employee_name' => $req->employee?->name ?? '-',
                    'employee_nip' => $req->employee?->nip ?? '-',
                    'department' => $req->employee?->department ?? '-',
                    'title' => ($req->leaveType?->name ?? 'Cuti') . " ({$req->total_days} hari)",
                    'date_label' => $range,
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

        $sorted = $items->sortByDesc('created_at')->values();

        $auditLogs = AuditLog::query()
            ->with('actor:id,name,role')
            ->latest('created_at')
            ->limit(100)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'actor_name' => $log->actor?->name ?? 'Sistem',
                'actor_role' => $log->actor?->role ?? '-',
                'action' => $log->action,
                'target_type' => $log->target_type,
                'description' => $log->description,
                'created_at' => $log->created_at?->translatedFormat('d M Y H:i:s'),
            ]);

        $departments = Employee::query()
            ->whereNotNull('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        return Inertia::render('Auth/Admin/RequestHistory/Index', [
            'items' => $sorted,
            'auditLogs' => $auditLogs,
            'departments' => $departments,
            'filters' => [
                'type' => $type,
                'status' => $status,
                'department' => $department,
                'search' => $search,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }
}
