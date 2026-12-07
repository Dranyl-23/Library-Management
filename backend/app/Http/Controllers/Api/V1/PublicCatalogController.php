<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CopyStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PublicBookResource;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Publisher;
use App\Services\PolicyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicCatalogController extends Controller
{
    public function __construct(public PolicyService $policyService) {}

    public function books(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 12), 1), 50);

        $query = Book::query()
            ->active()
            ->with(['category:id,name', 'publisher:id,name', 'authors:id,name'])
            ->withCount([
                'copies as total_copies_count' => fn ($q) => $q->where('status', '!=', CopyStatus::Archived),
                'availableCopies as available_copies_count',
            ]);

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

        return PublicBookResource::collection($query->orderBy($sortBy, $sortDir)->paginate($perPage));
    }

    public function showBook(Book $book): PublicBookResource
    {
        if ($book->archived_at !== null) {
            abort(404);
        }

        $book->load([
            'category:id,name',
            'publisher:id,name',
            'authors:id,name',
            'copies' => fn ($q) => $q->where('status', '!=', CopyStatus::Archived)->select(['id', 'book_id', 'status']),
        ])->loadCount([
            'copies as total_copies_count' => fn ($q) => $q->where('status', '!=', CopyStatus::Archived),
            'availableCopies as available_copies_count',
        ]);

        return new PublicBookResource($book);
    }

    public function cover(Book $book): StreamedResponse
    {
        if ($book->archived_at !== null || ! $book->cover_image_path || ! Storage::disk('public')->exists($book->cover_image_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($book->cover_image_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->select(['id', 'name', 'description'])
            ->withCount(['books as active_books_count' => fn ($q) => $q->active()])
            ->orderBy('name')
            ->limit(250)
            ->get();

        return response()->json(['data' => $categories]);
    }

    public function authors(): JsonResponse
    {
        $authors = Author::query()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->limit(500)
            ->get();

        return response()->json(['data' => $authors]);
    }

    public function publishers(): JsonResponse
    {
        $publishers = Publisher::query()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->limit(500)
            ->get();

        return response()->json(['data' => $publishers]);
    }

    public function policies(): JsonResponse
    {
        return response()->json([
            'data' => [
                'policies' => [
                    'max_active_loans' => $this->policyService->maxActiveLoans(),
                    'loan_duration_days' => $this->policyService->loanDurationDays(),
                    'max_renewals' => $this->policyService->maxRenewals(),
                    'renewal_duration_days' => $this->policyService->renewalDurationDays(),
                    'daily_fine_rate' => $this->policyService->dailyFineRate(),
                    'fine_grace_period_days' => $this->policyService->fineGracePeriodDays(),
                    'max_unpaid_fine_threshold' => $this->policyService->maxUnpaidFineThreshold(),
                    'reservation_hold_hours' => $this->policyService->reservationHoldHours(),
                    'max_active_reservations' => $this->policyService->maxActiveReservations(),
                    'due_soon_reminder_hours' => $this->policyService->dueSoonReminderHours(),
                    'hold_expiring_reminder_hours' => $this->policyService->holdExpiringReminderHours(),
                    'allow_public_registration' => $this->policyService->allowsPublicRegistration(),
                    'currency_code' => (string) $this->policyService->get('currency_code', 'PHP'),
                    'currency_symbol' => (string) $this->policyService->get('currency_symbol', '₱'),
                ],
                'library' => $this->policyService->publicInfo(),
                'stats' => [
                    'total_titles' => Book::query()->active()->count(),
                    'available_copies' => BookCopy::query()->where('status', CopyStatus::Available)->count(),
                    'total_categories' => Category::count(),
                ],
            ],
        ]);
    }
}
