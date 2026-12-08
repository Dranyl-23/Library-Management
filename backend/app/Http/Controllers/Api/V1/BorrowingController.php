<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BorrowingStatus;
use App\Enums\CopyCondition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReturnBorrowingRequest;
use App\Http\Requests\Api\V1\StoreBorrowingRequest;
use App\Http\Resources\Api\V1\BorrowingResource;
use App\Http\Resources\Api\V1\ReturnRecordResource;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\User;
use App\Services\CirculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BorrowingController extends Controller
{
    public function __construct(public CirculationService $circulationService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Borrowing::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $user = $request->user();

        $query = Borrowing::query()
            ->with(['member.user:id,email,status,email_verified_at', 'copy.book', 'returnRecord', 'fines.payments']);

        if (! $user || ! $user->hasPermission('circulation.view_all')) {
            $user?->loadMissing('member');
            $query->where('member_id', $user?->member?->id ?? 0);
        } elseif ($memberId = $request->integer('member_id')) {
            $query->where('member_id', $memberId);
        }

        if ($status = $request->query('status')) {
            if ($status === 'open') {
                $query->open();
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->boolean('overdue_only', false)) {
            $query->where(function ($q): void {
                $q->where('status', BorrowingStatus::Overdue)
                    ->orWhere(fn ($sq) => $sq->where('status', BorrowingStatus::Active)->where('due_date', '<', now()));
            });
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $escapedSearch = addcslashes(mb_substr($search, 0, 120), '%_\\');
            $query->where(function ($q) use ($escapedSearch): void {
                $q->whereHas('member', fn ($mq) => $mq
                    ->where('member_number', 'like', "%{$escapedSearch}%")
                    ->orWhere('first_name', 'like', "%{$escapedSearch}%")
                    ->orWhere('last_name', 'like', "%{$escapedSearch}%"))
                    ->orWhereHas('copy', fn ($cq) => $cq
                        ->where('accession_number', 'like', "%{$escapedSearch}%")
                        ->orWhere('barcode', 'like', "%{$escapedSearch}%")
                        ->orWhereHas('book', fn ($bq) => $bq->where('title', 'like', "%{$escapedSearch}%")));
            });
        }

        $dateFilters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        if (! empty($dateFilters['from'])) {
            $query->whereDate('borrow_date', '>=', $dateFilters['from']);
        }

        if (! empty($dateFilters['to'])) {
            $query->whereDate('borrow_date', '<=', $dateFilters['to']);
        }

        return BorrowingResource::collection($query->latest('borrow_date')->paginate($perPage));
    }

    public function store(StoreBorrowingRequest $request): JsonResponse
    {
        Gate::authorize('create', Borrowing::class);

        $validated = $request->validated();
        $member = Member::findOrFail($validated['member_id']);
        $copy = BookCopy::findOrFail($validated['copy_id']);

        /** @var User $staff */
        $staff = $request->user();

        $borrowing = $this->circulationService->checkout(
            member: $member,
            copy: $copy,
            staff: $staff,
            customDueDate: $validated['due_date'] ?? null,
        );

        return (new BorrowingResource($borrowing))->response()->setStatusCode(201);
    }

    public function show(Borrowing $borrowing): BorrowingResource
    {
        Gate::authorize('view', $borrowing);

        return new BorrowingResource($borrowing->load(['member.user:id,email,status,email_verified_at', 'copy.book', 'returnRecord', 'fines.payments']));
    }

    public function returnCopy(ReturnBorrowingRequest $request, Borrowing $borrowing): ReturnRecordResource
    {
        Gate::authorize('returnCopy', $borrowing);

        $validated = $request->validated();

        /** @var User $staff */
        $staff = $request->user();

        $returnRecord = $this->circulationService->returnCopy(
            borrowing: $borrowing,
            staff: $staff,
            conditionOnReturn: CopyCondition::from($validated['condition_on_return']),
            remarks: $validated['remarks'] ?? null,
            damageOrLostFineAmount: isset($validated['damage_or_lost_fine_amount']) ? (string) $validated['damage_or_lost_fine_amount'] : null,
        );

        return new ReturnRecordResource($returnRecord);
    }

    public function renew(Request $request, Borrowing $borrowing): BorrowingResource
    {
        Gate::authorize('renew', $borrowing);

        /** @var User $actor */
        $actor = $request->user();

        $renewed = $this->circulationService->renew($borrowing, $actor);

        return new BorrowingResource($renewed);
    }
}
