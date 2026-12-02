<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public static function log(
        string $activity,
        ?string $targetEntity = null,
        ?int $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $details = null
    ): void {
        try {
            $user = auth()->user();
            AuditLog::create([
                'user_id' => $user?->id,
                'username' => $user?->username ?? 'Anónimo',
                'role' => $user?->role?->name ?? 'vizitante',
                'activity' => $activity,
                'target_entity' => $targetEntity,
                'target_id' => $targetId,
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'details' => $details,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Silently catch to not interrupt main flow
        }
    }
}
