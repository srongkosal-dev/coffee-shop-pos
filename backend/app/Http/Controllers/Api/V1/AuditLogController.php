<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /audit-logs?type=Product&action=updated (admin only) */
class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = AuditLog::with('user:id,name')
            ->when($request->type, fn ($q, $t) => $q->where('auditable_type', $t))
            ->when($request->action, fn ($q, $a) => $q->where('action', $a))
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20));

        $logs->getCollection()->transform(fn ($log) => [
            'id' => $log->id,
            'user' => $log->user?->name,
            'action' => $log->action,
            'type' => $log->auditable_type,
            'record_id' => $log->auditable_id,
            'old_values' => $log->old_values,
            'new_values' => $log->new_values,
            'ip_address' => $log->ip_address,
            'created_at' => $log->created_at?->toIso8601String(),
        ]);

        return response()->json($logs);
    }
}
