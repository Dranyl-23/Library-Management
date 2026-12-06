<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CopyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBookCopyRequest;
use App\Http\Requests\Api\V1\UpdateBookCopyRequest;
use App\Http\Resources\Api\V1\BookCopyResource;
use App\Models\BookCopy;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookCopyController extends Controller
{
    public function __construct(public InventoryService $inventoryService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = BookCopy::query()->with(['book.category:id,name', 'book.publisher:id,name']);

        if ($bookId = $request->integer('book_id')) {
            $query->where('book_id', $bookId);
        }

        if ($status = $request->query('status')) {
            if ($status === 'checkoutable') {
                $query->whereIn('status', [CopyStatus::Available, CopyStatus::ReservedHold]);
            } else {
                $query->where('status', $status);
            }
        }

        if ($condition = $request->query('condition')) {
            $query->where('condition', $condition);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $escapedSearch = addcslashes(mb_substr($search, 0, 120), '%_\\');
            $query->where(function ($q) use ($escapedSearch): void {
                $q->where('accession_number', 'like', "%{$escapedSearch}%")
                    ->orWhere('barcode', 'like', "%{$escapedSearch}%")
                    ->orWhereHas('book', fn ($bq) => $bq->where('title', 'like', "%{$escapedSearch}%"));
            });
        }

        return BookCopyResource::collection($query->latest('id')->paginate($perPage));
    }

    public function store(StoreBookCopyRequest $request): JsonResponse
    {
        $copy = $this->inventoryService->registerCopy($request->validated(), $request->user());

        return (new BookCopyResource($copy))->response()->setStatusCode(201);
    }

    public function show(BookCopy $bookCopy): BookCopyResource
    {
        return new BookCopyResource($bookCopy->load(['book.category:id,name', 'book.publisher:id,name']));
    }

    public function update(UpdateBookCopyRequest $request, BookCopy $bookCopy): BookCopyResource
    {
        $updated = $this->inventoryService->updateCopy($bookCopy, $request->validated(), $request->user());

        return new BookCopyResource($updated);
    }
}
