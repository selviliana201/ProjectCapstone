<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    protected $fillable = [
        'name',
        'default_quota',
        'requires_attachment',
        'description',
    ];

    protected $casts = [
        'default_quota' => 'integer',
        'requires_attachment' => 'boolean',
    ];

    public function balances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function isInUse(): bool
    {
        return $this->balances()->exists() || $this->leaveRequests()->exists();
    }
}
