<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\ShiftRequest;
use App\Models\ShiftSchedule;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class ShiftLeaveReportController extends Controller
{
    /**
     * KF-12 / UC-11: Menampilkan laporan rekap shift dan cuti pegawai per periode.
     */
    public function index(Request $request)
    {
        $report = $this->buildReportData($request);

        $departments = Employee::query()
            ->whereNotNull('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $employees = Employee::query()
            ->orderBy('name')
            ->get(['id', 'nip', 'name', 'department']);

        return Inertia::render('Auth/Admin/ShiftLeaveReport/Index', [
            'rows' => $report['rows'],
            'shifts' => $report['shifts'],
            'summary' => $report['summary'],
            'departments' => $departments,
            'employees' => $employees,
            'filters' => $report['filters'],
        ]);
    }

    /**
     * KF-12 / UC-11: Ekspor laporan rekap shift & cuti ke format PDF (DomPDF).
     */
    public function exportPdf(Request $request)
    {
        $report = $this->buildReportData($request);

        $pdf = Pdf::loadView('reports.shift-leave-pdf', [
            'rows' => $report['rows'],
            'shifts' => $report['shifts'],
            'summary' => $report['summary'],
            'filters' => $report['filters'],
            'generatedAt' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        $filename = "laporan-rekap-shift-cuti-{$report['filters']['start_date']}-sd-{$report['filters']['end_date']}.pdf";

        return $pdf->download($filename);
    }

    /**
     * KF-12 / UC-11: Ekspor laporan rekap shift & cuti ke format Excel (.xls).
     */
    public function exportExcel(Request $request)
    {
        $report = $this->buildReportData($request);
        $filename = "laporan-rekap-shift-cuti-{$report['filters']['start_date']}-sd-{$report['filters']['end_date']}.xls";

        $html = view('reports.shift-leave-excel', [
            'rows' => $report['rows'],
            'shifts' => $report['shifts'],
            'summary' => $report['summary'],
            'filters' => $report['filters'],
            'generatedAt' => now()->translatedFormat('d F Y H:i'),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    private function buildReportData(Request $request): array
    {
        $startDate = (string) $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = (string) $request->input('end_date', now()->endOfMonth()->toDateString());
        $department = (string) $request->input('department', '');
        $employeeId = (string) $request->input('employee_id', '');

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();
        if ($end->lt($start)) {
            $end = $start->copy()->endOfDay();
            $endDate = $start->toDateString();
        }
        $year = (int) $start->year;

        $empQuery = Employee::query()->orderBy('name');
        if ($department !== '') {
            $empQuery->where('department', $department);
        }
        if ($employeeId !== '') {
            $empQuery->where('id', $employeeId);
        }

        $employees = $empQuery->get(['id', 'nip', 'name', 'department', 'position']);
        $employeeIds = $employees->pluck('id');

        $shifts = Shift::orderBy('start_time')->get(['id', 'name', 'start_time', 'end_time']);

        $schedules = ShiftSchedule::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('schedule_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->groupBy('employee_id');

        $shiftRequests = ShiftRequest::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('request_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->groupBy('employee_id');

        $leaveRequests = LeaveRequest::query()
            ->with('leaveType:id,name')
            ->whereIn('employee_id', $employeeIds)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get()
            ->groupBy('employee_id');

        $balances = LeaveBalance::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->get()
            ->groupBy('employee_id');

        $totalSchedulesAll = 0;
        $totalSwapsApprovedAll = 0;
        $totalLeaveDaysAll = 0;

        $rows = $employees->map(function (Employee $emp) use (
            $shifts,
            $schedules,
            $shiftRequests,
            $leaveRequests,
            $balances,
            $start,
            $end,
            &$totalSchedulesAll,
            &$totalSwapsApprovedAll,
            &$totalLeaveDaysAll
        ) {
            $empSchedules = $schedules->get($emp->id, collect());
            $empShiftReqs = $shiftRequests->get($emp->id, collect());
            $empLeaves = $leaveRequests->get($emp->id, collect());
            $empBalances = $balances->get($emp->id, collect());

            $shiftBreakdown = [];
            foreach ($shifts as $shift) {
                $shiftBreakdown[$shift->name] = $empSchedules->where('shift_id', $shift->id)->count();
            }

            $approvedSwaps = $empShiftReqs->where('status', 'approved')->count();
            $pendingSwaps = $empShiftReqs->where('status', 'pending')->count();

            // Hitung hari cuti yang jatuh di dalam rentang laporan
            $leaveDaysInPeriod = 0;
            $leaveTypesSummary = [];
            foreach ($empLeaves as $leave) {
                $effStart = $leave->start_date->copy()->max($start);
                $effEnd = $leave->end_date->copy()->min($end);
                $days = (int) $effStart->diffInDays($effEnd) + 1;
                $leaveDaysInPeriod += $days;
                $tName = $leave->leaveType?->name ?? 'Cuti';
                $leaveTypesSummary[$tName] = ($leaveTypesSummary[$tName] ?? 0) + $days;
            }

            $totalRemainingQuota = (int) $empBalances->sum('remaining_days');
            $totalAllocatedQuota = (int) $empBalances->sum('allocated_days');

            $totalSchedulesAll += $empSchedules->count();
            $totalSwapsApprovedAll += $approvedSwaps;
            $totalLeaveDaysAll += $leaveDaysInPeriod;

            return [
                'employee_id' => $emp->id,
                'nip' => $emp->nip,
                'name' => $emp->name,
                'department' => $emp->department,
                'position' => $emp->position,
                'total_schedules' => $empSchedules->count(),
                'shift_breakdown' => $shiftBreakdown,
                'approved_swaps' => $approvedSwaps,
                'pending_swaps' => $pendingSwaps,
                'leave_days' => $leaveDaysInPeriod,
                'leave_breakdown' => $leaveTypesSummary,
                'remaining_quota' => $totalRemainingQuota,
                'allocated_quota' => $totalAllocatedQuota,
            ];
        })->values();

        return [
            'rows' => $rows,
            'shifts' => $shifts->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
            'summary' => [
                'total_employees' => $rows->count(),
                'total_schedules' => $totalSchedulesAll,
                'total_swaps_approved' => $totalSwapsApprovedAll,
                'total_leave_days' => $totalLeaveDaysAll,
            ],
            'filters' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'department' => $department,
                'employee_id' => $employeeId,
            ],
        ];
    }
}
