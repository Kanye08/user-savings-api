<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

trait AuditLogger
{
    
    protected function log(
        string $action,
        ?User $user,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $entityType = null,
        ?string $entityId = null
    ): void {
        try {
            DB::table('audit_logs')->insert([
                'id'          => (string) Str::uuid(),
                'user_id'     => $user?->id,
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'old_values'  => $oldValues ? json_encode($oldValues) : null,
                'new_values'  => $newValues ? json_encode($newValues) : null,
                'ip_address'  => request()?->ip(),
                'user_agent'  => request()?->userAgent(),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            // Never let audit log failures break the main flow
            Log::error('AuditLog write failed: ' . $e->getMessage(), ['action' => $action]);
        }
    }
}