<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ShiftController extends Controller
{
    /**
     * KF-01 / UC-02: Menampilkan daftar master shift.
     */
    public function index()
    {
        $shifts = Shift::query()
            ->withCount(['schedules', 'fromShiftRequests', 'toShiftRequests'])
            ->orderBy('start_time')
            ->get()
            ->map(fn (Shift $shift) => [
                'id' => $shift->id,
                'name' => $shift->name,
                'start_time' => $shift->start_time,
                'end_time' => $shift->end_time,
                'description' => $shift->description,
                'overnight' => $shift->isOvernight(),
                'schedules_count' => $shift->schedules_count,
                'in_use' => $shift->schedules_count > 0
                    || $shift->from_shift_requests_count > 0
                    || $shift->to_shift_requests_count > 0,
            ]);

        return Inertia::render('Auth/Admin/Shift/Index', [
            'shifts' => $shifts,
        ]);
    }

    /**
     * KF-01 / UC-02: Menambah master shift baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:shifts,name'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama shift wajib diisi.',
            'name.unique' => 'Nama shift sudah terdaftar.',
            'start_time.required' => 'Jam masuk wajib diisi.',
            'end_time.required' => 'Jam pulang wajib diisi.',
            'end_time.different' => 'Jam pulang tidak boleh sama dengan jam masuk.',
        ]);

        $shift = Shift::create($validated);

        AuditLogger::record(
            'shift.created',
            'Shift',
            $shift->id,
            "Menambahkan master shift {$shift->name} ({$shift->start_time} - {$shift->end_time}).",
            $validated
        );

        return back()->with('success', "Master shift {$shift->name} berhasil ditambahkan.");
    }

    /**
     * KF-01 / UC-02: Memperbarui master shift.
     */
    public function update(Request $request, Shift $shift)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('shifts', 'name')->ignore($shift->id)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama shift wajib diisi.',
            'name.unique' => 'Nama shift sudah terdaftar.',
            'end_time.different' => 'Jam pulang tidak boleh sama dengan jam masuk.',
        ]);

        $before = $shift->only(['name', 'start_time', 'end_time', 'description']);
        $shift->update($validated);

        AuditLogger::record(
            'shift.updated',
            'Shift',
            $shift->id,
            "Memperbarui master shift {$shift->name} ({$shift->start_time} - {$shift->end_time}).",
            ['before' => $before, 'after' => $validated]
        );

        return back()->with('success', "Master shift {$shift->name} berhasil diperbarui.");
    }

    /**
     * KF-01 / UC-02: Menghapus master shift (ditolak bila sedang dipakai).
     */
    public function destroy(Shift $shift)
    {
        if ($shift->isInUse()) {
            return back()->with('error', "Shift {$shift->name} sedang dipakai pada jadwal atau pengajuan dan tidak dapat dihapus.");
        }

        $name = $shift->name;
        $id = $shift->id;
        $shift->delete();

        AuditLogger::record(
            'shift.deleted',
            'Shift',
            $id,
            "Menghapus master shift {$name}."
        );

        return back()->with('success', "Master shift {$name} berhasil dihapus.");
    }
}
