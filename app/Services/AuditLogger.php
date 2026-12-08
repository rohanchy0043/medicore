<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    public function log(Request $request, string $action, ?Model $record = null, array $metadata = []): void
    {
        AuditLog::create(['user_id' => $request->user()?->id, 'action' => $action, 'auditable_type' => $record?->getMorphClass(), 'auditable_id' => $record?->getKey(), 'metadata' => $metadata, 'ip_address' => $request->ip()]);
    }
}
