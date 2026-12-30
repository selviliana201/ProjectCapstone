<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

/**
 * Pencatat jejak audit (KNF-03) untuk seluruh aktivitas penting
 * pada modul shift, cuti, dan persetujuan.
 */
class AuditLogger
{
    public static function record(
        string $action,
        string $targetType,
        ?int $targetId,
        string $description,
        array $metadata = [],
        ?int $actorId = null
    ): AuditLog {
        return AuditLog::create([
            'actor_id' => $actorId ?? Auth::id(),
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }
}
