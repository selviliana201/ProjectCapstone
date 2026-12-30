<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'description',
    ];

    public function schedules(): HasMany
    {
        return $this->hasMany(ShiftSchedule::class);
    }

    public function fromShiftRequests(): HasMany
    {
        return $this->hasMany(ShiftRequest::class, 'from_shift_id');
    }

    public function toShiftRequests(): HasMany
    {
        return $this->hasMany(ShiftRequest::class, 'to_shift_id');
    }

    public function isOvernight(): bool
    {
        return $this->end_time <= $this->start_time;
    }

    public function isInUse(): bool
    {
        return $this->schedules()->exists()
            || $this->fromShiftRequests()->exists()
            || $this->toShiftRequests()->exists();
    }
}
