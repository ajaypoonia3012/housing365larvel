<?php

namespace App\Core\Audit;

use App\Core\Audit\CrmAuditLog;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;

class CrmAuditService
{
    public function log(
        ?User $user,
        ?Model $auditable,
        string $event,
        array $oldValues = [],
        array $newValues = []
    ): CrmAuditLog {
        $request = app()->bound('request') ? request() : null;

        return CrmAuditLog::create([
            'user_id' => $user?->id ?? auth()->id(),
            'auditable_type' => $auditable ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'event' => $event,
            'old_values' => empty($oldValues) ? null : $oldValues,
            'new_values' => empty($newValues) ? null : $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
