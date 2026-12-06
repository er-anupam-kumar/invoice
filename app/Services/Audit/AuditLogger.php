<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogger
{
    public function record(Request $request, string $action, ?string $entityType = null, ?int $entityId = null, ?array $before = null, ?array $after = null): AuditLog
    {
        $business = $request->attributes->get('business');
        $user = $request->user();

        return AuditLog::create([
            'user_id' => $user?->id,
            'vendor_id' => $business?->vendor_id ?? $user?->vendor_id,
            'business_id' => $business?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before' => $before,
            'after' => $after,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
