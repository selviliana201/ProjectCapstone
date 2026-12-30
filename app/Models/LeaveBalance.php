<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'year',
        'allocated_days',
        'remaining_days',
    ];

    protected $casts = [
        'year' => 'integer',
        'allocated_days' => 'integer',
        'remaining_days' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function getUsedDaysAttribute(): int
    {
        return max(0, $this->allocated_days - $this->remaining_days);
    }
}
