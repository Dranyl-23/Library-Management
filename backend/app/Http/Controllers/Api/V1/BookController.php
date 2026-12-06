<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBookRequest;
use App\Http\Requests\Api\V1\UpdateBookRequest;
use App\Http\Resources\Api\V1\BookResource;
use App\Models\Book;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookController extends Controller
{
    public function __construct(public CatalogService $catalogService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = Book::query()
            ->with(['category:id,name', 'publisher:id,name', 'authors:id,name'])
            ->withCount([
                'copies as total_copies_count',
                'availableCopies as available_copies_count',
            ]);

        $canViewArchived = $request->user()?->hasAnyPermission(['catalog.manage', 'catalog.archive']) ?? false;
        $includeArchived = $request->boolean('include_archived', false) && $canViewArchived;
        if (! $includeArchived) {
            $query->active();
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $escapedSearch = addcslashes(mb_substr($search, 0, 120), '%_\\');
            $query->where(function ($q) use ($escapedSearch): void {
                $q->where('title', 'like', "%{$escapedSearch}%")
                    ->orWhere('isbn', 'like', "%{$escapedSearch}%")
                    ->orWhereHas('authors', fn ($aq) => $aq->where('name', 'like', "%{$escapedSearch}%"));
            });
        }

        if ($categoryId = $request->integer('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($authorId = $request->integer('author_id')) {
            $query->whereHas('authors', fn ($aq) => $aq->where('authors.id', $authorId));
        }

        if ($publisherId = $request->integer('publisher_id')) {
            $query->where('publisher_id', $publisherId);
        }

        if ($request->boolean('available_only', false)) {
            $query->whereHas('availableCopies');
        }

        $allowedSorts = ['title', 'publication_year', 'created_at'];
        $sortBy = in_array($request->query('sort_by'), $allowedSorts, true) ? $request->query('sort_by') : 'title';
        $sortDir = $request->query('sort_dir') === 'desc' ? 'desc' : 'asc';

        return BookResource::collection($query->orderBy($sortBy, $sortDir)->paginate($perPage));
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = $this->catalogService->createBook($request->validated(), $request->user());

        return (new BookResource($book))->response()->setStatusCode(201);
    }

    public function show(Request $request, Book $book): BookResource
    {
        if ($book->archived_at !== null && ! ($request->user()?->hasAnyPermission(['catalog.manage', 'catalog.archive']) ?? false)) {
            abort(404);
        }

        $book->load(['category:id,name', 'publisher:id,name', 'authors:id,name', 'copies'])
            ->loadCount([
                'copies as total_copies_count',
                'availableCopies as available_copies_count',
            ]);

        return new BookResource($book);
    }

    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $updated = $this->catalogService->updateBook($book, $request->validated(), $request->user());

        return new BookResource($updated);
    }

    public function archive(Request $request, Book $book): BookResource
    {
        $archived = $this->catalogService->archiveBook($book, $request->user());

        return new BookResource($archived);
    }

    public function restore(Request $request, Book $book): BookResource
    {
        $restored = $this->catalogService->restoreBook($book, $request->user());

        return new BookResource($restored);
    }

    public function uploadCover(Request $request, Book $book): BookResource
    {
        $request->validate([
            'cover' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $updated = $this->catalogService->uploadCover($book, $request->file('cover'), $request->user());

        return new BookResource($updated);
    }

    public function removeCover(Request $request, Book $book): BookResource
    {
        $updated = $this->catalogService->removeCover($book, $request->user());

        return new BookResource($updated);
    }
}
