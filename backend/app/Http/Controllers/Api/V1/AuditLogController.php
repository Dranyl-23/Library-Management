<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        $query = AuditLog::query()->with('actor:id,name,email');

        if ($action = $request->query('action')) {
            $query->where('action', $action);
        }

        if ($actorId = $request->integer('actor_user_id')) {
            $query->where('actor_user_id', $actorId);
        }

        return response()->json($query->latest('id')->paginate($perPage));
    }
}
