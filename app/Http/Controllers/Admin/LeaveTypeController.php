<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LeaveTypeController extends Controller
{
    /**
     * KF-06 / UC-06: Menampilkan daftar jenis cuti dan saldo cuti pegawai per tahun.
     */
    public function index(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $department = (string) $request->input('department', '');
        $search = trim((string) $request->input('search', ''));

        $leaveTypes = LeaveType::query()
            ->withCount(['balances', 'leaveRequests'])
            ->orderBy('name')
            ->get()
            ->map(fn (LeaveType $type) => [
                'id' => $type->id,
                'name' => $type->name,
                'default_quota' => $type->default_quota,
                'requires_attachment' => $type->requires_attachment,
                'description' => $type->description,
                'in_use' => $type->balances_count > 0 || $type->leave_requests_count > 0,
            ]);

        $employeesQuery = Employee::query()
            ->with(['leaveBalances' => fn ($q) => $q->where('year', $year)->with('leaveType:id,name')])
            ->where('status', 'Aktif')
            ->orderBy('name');

        if ($department !== '') {
            $employeesQuery->where('department', $department);
        }

        if ($search !== '') {
            $employeesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $employeeBalances = $employeesQuery->get()->map(function (Employee $emp) use ($leaveTypes) {
            $balancesByType = $emp->leaveBalances->keyBy('leave_type_id');

            return [
                'employee_id' => $emp->id,
                'nip' => $emp->nip,
                'name' => $emp->name,
                'department' => $emp->department,
                'position' => $emp->position,
                'balances' => $leaveTypes->map(function ($type) use ($balancesByType) {
                    $bal = $balancesByType->get($type['id']);
                    return [
                        'id' => $bal?->id,
                        'leave_type_id' => $type['id'],
                        'leave_type_name' => $type['name'],
                        'allocated_days' => $bal?->allocated_days ?? 0,
                        'remaining_days' => $bal?->remaining_days ?? 0,
                        'used_days' => $bal ? $bal->used_days : 0,
                        'initialized' => $bal !== null,
                    ];
                })->values(),
            ];
        });

        $departments = Employee::query()
            ->whereNotNull('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        return Inertia::render('Auth/Admin/LeaveType/Index', [
            'leaveTypes' => $leaveTypes,
            'employeeBalances' => $employeeBalances,
            'departments' => $departments,
            'filters' => [
                'year' => $year,
                'department' => $department,
                'search' => $search,
            ],
        ]);
    }

    /**
     * KF-06 / UC-06: Menambah jenis cuti baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:leave_types,name'],
            'default_quota' => ['required', 'integer', 'min:1', 'max:365'],
            'requires_attachment' => ['boolean'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama jenis cuti wajib diisi.',
            'name.unique' => 'Jenis cuti sudah terdaftar.',
            'default_quota.required' => 'Kuota hari wajib diisi.',
        ]);

        $validated['requires_attachment'] = (bool) ($validated['requires_attachment'] ?? false);

        $leaveType = LeaveType::create($validated);

        AuditLogger::record(
            'leave_type.created',
            'LeaveType',
            $leaveType->id,
            "Menambahkan jenis cuti {$leaveType->name} (kuota {$leaveType->default_quota} hari).",
            $validated
        );

        return back()->with('success', "Jenis cuti {$leaveType->name} berhasil ditambahkan.");
    }

    /**
     * KF-06 / UC-06: Memperbarui jenis cuti.
     */
    public function update(Request $request, LeaveType $leaveType)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('leave_types', 'name')->ignore($leaveType->id)],
            'default_quota' => ['required', 'integer', 'min:1', 'max:365'],
            'requires_attachment' => ['boolean'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['requires_attachment'] = (bool) ($validated['requires_attachment'] ?? false);

        $before = $leaveType->only(['name', 'default_quota', 'requires_attachment', 'description']);
        $leaveType->update($validated);

        AuditLogger::record(
            'leave_type.updated',
            'LeaveType',
            $leaveType->id,
            "Memperbarui jenis cuti {$leaveType->name}.",
            ['before' => $before, 'after' => $validated]
        );

        return back()->with('success', "Jenis cuti {$leaveType->name} berhasil diperbarui.");
    }

    /**
     * KF-06: Menghapus jenis cuti bila belum digunakan.
     */
    public function destroy(LeaveType $leaveType)
    {
        if ($leaveType->isInUse()) {
            return back()->with('error', "Jenis cuti {$leaveType->name} sedang digunakan pada saldo atau pengajuan cuti dan tidak dapat dihapus.");
        }

        $name = $leaveType->name;
        $id = $leaveType->id;
        $leaveType->delete();

        AuditLogger::record(
            'leave_type.deleted',
            'LeaveType',
            $id,
            "Menghapus jenis cuti {$name}."
        );

        return back()->with('success', "Jenis cuti {$name} berhasil dihapus.");
    }

    /**
     * KF-06 / UC-06: Mengatur atau memperbarui saldo cuti pegawai per tahun.
     */
    public function upsertBalance(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'allocated_days' => ['required', 'integer', 'min:0', 'max:365'],
            'remaining_days' => ['required', 'integer', 'min:0', 'max:365', 'lte:allocated_days'],
        ], [
            'remaining_days.lte' => 'Sisa hari cuti tidak boleh melebihi kuota alokasi.',
        ]);

        $balance = LeaveBalance::updateOrCreate(
            [
                'employee_id' => $validated['employee_id'],
                'leave_type_id' => $validated['leave_type_id'],
                'year' => $validated['year'],
            ],
            [
                'allocated_days' => $validated['allocated_days'],
                'remaining_days' => $validated['remaining_days'],
            ]
        );

        $balance->load(['employee:id,name', 'leaveType:id,name']);

        AuditLogger::record(
            'leave_balance.updated',
            'LeaveBalance',
            $balance->id,
            "Mengatur saldo {$balance->leaveType->name} {$balance->employee->name} tahun {$balance->year}: kuota {$balance->allocated_days} hari, sisa {$balance->remaining_days} hari.",
            $validated
        );

        return back()->with('success', "Saldo cuti {$balance->employee->name} berhasil disimpan.");
    }

    /**
     * KF-06: Inisialisasi saldo cuti tahunan untuk seluruh pegawai aktif yang belum punya saldo di tahun terpilih.
     */
    public function initializeYear(Request $request)
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
        ]);

        $year = (int) $validated['year'];
        $employees = Employee::where('status', 'Aktif')->get(['id']);
        $leaveTypes = LeaveType::all();

        $created = 0;

        DB::transaction(function () use ($employees, $leaveTypes, $year, &$created) {
            foreach ($employees as $emp) {
                foreach ($leaveTypes as $type) {
                    $balance = LeaveBalance::firstOrCreate(
                        [
                            'employee_id' => $emp->id,
                            'leave_type_id' => $type->id,
                            'year' => $year,
                        ],
                        [
                            'allocated_days' => $type->default_quota,
                            'remaining_days' => $type->default_quota,
                        ]
                    );
                    if ($balance->wasRecentlyCreated) {
                        $created++;
                    }
                }
            }

            AuditLogger::record(
                'leave_balance.initialized',
                'LeaveBalance',
                null,
                "Menginisialisasi saldo cuti tahun {$year} ({$created} entri baru dibuat).",
                ['year' => $year, 'created' => $created]
            );
        });

        return back()->with('success', "Inisialisasi saldo cuti tahun {$year} selesai ({$created} entri baru ditambahkan).");
    }
}
