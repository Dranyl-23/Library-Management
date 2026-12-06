<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Category::query()->withCount('books');

        if ($search = trim((string) $request->query('search', ''))) {
            $escapedSearch = addcslashes(mb_substr($search, 0, 120), '%_\\');
            $query->where('name', 'like', "%{$escapedSearch}%");
        }

        return CategoryResource::collection($query->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category = Category::create($validated);

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'category.created',
            subjectType: Category::class,
            subjectId: $category->id,
            after: $category->toArray(),
        );

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category->loadCount('books'));
    }

    public function update(Request $request, Category $category): CategoryResource
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120', Rule::unique('categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $before = $category->toArray();
        $category->update($validated);

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'category.updated',
            subjectType: Category::class,
            subjectId: $category->id,
            before: $before,
            after: $category->fresh()?->toArray(),
        );

        return new CategoryResource($category);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        if ($category->books()->exists()) {
            throw new DomainException(
                message: 'Cannot delete a category that has books assigned to it.',
                errorCode: 'CATEGORY_IN_USE',
                statusCode: 409,
            );
        }

        $before = $category->toArray();
        $categoryId = $category->id;
        $category->delete();

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'category.deleted',
            subjectType: Category::class,
            subjectId: $categoryId,
            before: $before,
        );

        return response()->json(null, 204);
    }
}
