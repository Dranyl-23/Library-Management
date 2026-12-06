<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AuditLogResource;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'actor_user_id' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 25);

        $query = AuditLog::query()->with('actor:id,name,email');

        if (! empty($validated['action'])) {
            $query->where('action', $validated['action']);
        }

        if (! empty($validated['actor_user_id'])) {
            $query->where('actor_user_id', (int) $validated['actor_user_id']);
        }

        if (! empty($validated['search'])) {
            $escapedSearch = addcslashes(trim($validated['search']), '%_\\');
            $query->where(function ($q) use ($escapedSearch): void {
                $q->where('action', 'like', "%{$escapedSearch}%")
                    ->orWhere('subject_type', 'like', "%{$escapedSearch}%")
                    ->orWhereHas('actor', fn ($aq) => $aq->where('name', 'like', "%{$escapedSearch}%")->orWhere('email', 'like', "%{$escapedSearch}%"));
            });
        }

        if (! empty($validated['from'])) {
            $query->where('created_at', '>=', Carbon::parse($validated['from'])->startOfDay());
        }

        if (! empty($validated['to'])) {
            $query->where('created_at', '<=', Carbon::parse($validated['to'])->endOfDay());
        }

        return AuditLogResource::collection($query->latest('id')->paginate($perPage));
    }
}
