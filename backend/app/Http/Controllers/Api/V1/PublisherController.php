<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PublisherResource;
use App\Models\Publisher;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublisherController extends Controller
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Publisher::query()->withCount('books');

        if ($search = trim((string) $request->query('search', ''))) {
            $escapedSearch = addcslashes(mb_substr($search, 0, 120), '%_\\');
            $query->where('name', 'like', "%{$escapedSearch}%");
        }

        return PublisherResource::collection($query->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        $publisher = Publisher::create($validated);

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'publisher.created',
            subjectType: Publisher::class,
            subjectId: $publisher->id,
            after: $publisher->toArray(),
        );

        return (new PublisherResource($publisher))->response()->setStatusCode(201);
    }

    public function show(Publisher $publisher): PublisherResource
    {
        return new PublisherResource($publisher->loadCount('books'));
    }

    public function update(Request $request, Publisher $publisher): PublisherResource
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        $before = $publisher->toArray();
        $publisher->update($validated);

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'publisher.updated',
            subjectType: Publisher::class,
            subjectId: $publisher->id,
            before: $before,
            after: $publisher->fresh()?->toArray(),
        );

        return new PublisherResource($publisher);
    }

    public function destroy(Request $request, Publisher $publisher): JsonResponse
    {
        if ($publisher->books()->exists()) {
            return response()->json([
                'message' => 'Cannot delete publisher because it is linked to existing books.',
                'error_code' => 'PUBLISHER_IN_USE',
            ], 409);
        }

        $before = $publisher->toArray();
        $publisherId = $publisher->id;
        $publisher->delete();

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'publisher.deleted',
            subjectType: Publisher::class,
            subjectId: $publisherId,
            before: $before,
        );

        return response()->json(null, 204);
    }
}
