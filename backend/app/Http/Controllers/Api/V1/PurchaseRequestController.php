<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PurchaseRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReviewPurchaseRequest;
use App\Http\Requests\Api\V1\StorePurchaseRequest;
use App\Http\Resources\Api\V1\PurchaseRequestResource;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\PurchaseRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PurchaseRequestController extends Controller
{
    public function __construct(public PurchaseRequestService $purchaseRequestService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PurchaseRequest::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $user = $request->user();

        $query = PurchaseRequest::query()
            ->with(['requester:id,name,email', 'reviewer:id,name', 'createdBook:id,title,isbn']);

        if (! $user || ! $user->hasAnyPermission(['acquisitions.view', 'acquisitions.manage'])) {
            $query->where('requested_by_user_id', $user?->id ?? 0);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $escapedSearch = addcslashes(mb_substr($search, 0, 120), '%_\\');
            $query->where(function ($q) use ($escapedSearch): void {
                $q->where('title', 'like', "%{$escapedSearch}%")
                    ->orWhere('author', 'like', "%{$escapedSearch}%")
                    ->orWhere('isbn', 'like', "%{$escapedSearch}%");
            });
        }

        return PurchaseRequestResource::collection($query->latest('id')->paginate($perPage));
    }

    public function store(StorePurchaseRequest $request): JsonResponse
    {
        Gate::authorize('create', PurchaseRequest::class);

        /** @var User $user */
        $user = $request->user();

        $created = $this->purchaseRequestService->create($request->validated(), $user);

        return (new PurchaseRequestResource($created))->response()->setStatusCode(201);
    }

    public function show(PurchaseRequest $purchaseRequest): PurchaseRequestResource
    {
        Gate::authorize('view', $purchaseRequest);

        return new PurchaseRequestResource(
            $purchaseRequest->load(['requester:id,name,email', 'reviewer:id,name', 'createdBook:id,title,isbn'])
        );
    }

    public function approve(ReviewPurchaseRequest $request, PurchaseRequest $purchaseRequest): PurchaseRequestResource
    {
        Gate::authorize('review', PurchaseRequest::class);

        /** @var User $staff */
        $staff = $request->user();

        return new PurchaseRequestResource(
            $this->purchaseRequestService->transition($purchaseRequest, PurchaseRequestStatus::Approved, $staff, $request->validated())
        );
    }

    public function order(ReviewPurchaseRequest $request, PurchaseRequest $purchaseRequest): PurchaseRequestResource
    {
        Gate::authorize('review', PurchaseRequest::class);

        /** @var User $staff */
        $staff = $request->user();

        return new PurchaseRequestResource(
            $this->purchaseRequestService->transition($purchaseRequest, PurchaseRequestStatus::Ordered, $staff, $request->validated())
        );
    }

    public function receive(ReviewPurchaseRequest $request, PurchaseRequest $purchaseRequest): PurchaseRequestResource
    {
        Gate::authorize('review', PurchaseRequest::class);

        /** @var User $staff */
        $staff = $request->user();

        return new PurchaseRequestResource(
            $this->purchaseRequestService->transition($purchaseRequest, PurchaseRequestStatus::Received, $staff, $request->validated())
        );
    }

    public function reject(ReviewPurchaseRequest $request, PurchaseRequest $purchaseRequest): PurchaseRequestResource
    {
        Gate::authorize('review', PurchaseRequest::class);

        /** @var User $staff */
        $staff = $request->user();

        return new PurchaseRequestResource(
            $this->purchaseRequestService->transition($purchaseRequest, PurchaseRequestStatus::Rejected, $staff, $request->validated())
        );
    }
}
