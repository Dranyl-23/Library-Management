<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AuthorResource;
use App\Models\Author;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuthorController extends Controller
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Author::query()->withCount('books');

        if ($search = trim((string) $request->query('search', ''))) {
            $escapedSearch = addcslashes(mb_substr($search, 0, 120), '%_\\');
            $query->where('name', 'like', "%{$escapedSearch}%");
        }

        return AuthorResource::collection($query->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'biography' => ['nullable', 'string', 'max:2000'],
        ]);

        $author = Author::create($validated);

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'author.created',
            subjectType: Author::class,
            subjectId: $author->id,
            after: $author->toArray(),
        );

        return (new AuthorResource($author))->response()->setStatusCode(201);
    }

    public function show(Author $author): AuthorResource
    {
        return new AuthorResource($author->loadCount('books'));
    }

    public function update(Request $request, Author $author): AuthorResource
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'biography' => ['nullable', 'string', 'max:2000'],
        ]);

        $before = $author->toArray();
        $author->update($validated);

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'author.updated',
            subjectType: Author::class,
            subjectId: $author->id,
            before: $before,
            after: $author->fresh()?->toArray(),
        );

        return new AuthorResource($author);
    }

    public function destroy(Request $request, Author $author): JsonResponse
    {
        if ($author->books()->exists()) {
            throw new DomainException(
                message: 'Cannot delete an author that is linked to catalog books.',
                errorCode: 'AUTHOR_IN_USE',
                statusCode: 409,
            );
        }

        $before = $author->toArray();
        $authorId = $author->id;
        $author->delete();

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'author.deleted',
            subjectType: Author::class,
            subjectId: $authorId,
            before: $before,
        );

        return response()->json(null, 204);
    }
}
