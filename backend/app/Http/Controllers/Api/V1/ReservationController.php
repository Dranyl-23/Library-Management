<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreReservationRequest;
use App\Http\Resources\Api\V1\BorrowingResource;
use App\Http\Resources\Api\V1\ReservationResource;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    public function __construct(public ReservationService $reservationService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Reservation::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $user = $request->user();

        $query = Reservation::query()->with(['member.user:id,email,status,email_verified_at', 'book', 'fulfilledCopy']);

        if (! $user || ! $user->hasPermission('reservations.view_all')) {
            $user?->loadMissing('member');
            $query->where('member_id', $user?->member?->id ?? 0);
        } elseif ($memberId = $request->integer('member_id')) {
            $query->where('member_id', $memberId);
        }

        if ($bookId = $request->integer('book_id')) {
            $query->where('book_id', $bookId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return ReservationResource::collection($query->orderBy('queue_position')->latest('reservation_date')->paginate($perPage));
    }

    public function store(StoreReservationRequest $request): JsonResponse
    {
        Gate::authorize('create', Reservation::class);

        $validated = $request->validated();

        /** @var User $user */
        $user = $request->user();

        // Users without reservations.manage can only place reservations for their own member record
        if (! $user->hasPermission('reservations.manage')) {
            $user->loadMissing('member');
            if (isset($validated['member_id']) && (int) $validated['member_id'] !== (int) $user->member?->id) {
                abort(403, 'You may only place reservations for your own account.');
            }
            $memberId = $user->member?->id;
        } else {
            $user->loadMissing('member');
            $memberId = $validated['member_id'] ?? $user->member?->id;
        }

        $member = Member::findOrFail($memberId);
        $book = Book::findOrFail($validated['book_id']);

        $reservation = $this->reservationService->placeReservation($member, $book, $user);

        return (new ReservationResource($reservation))->response()->setStatusCode(201);
    }

    public function cancel(Request $request, Reservation $reservation): ReservationResource
    {
        Gate::authorize('cancel', $reservation);

        /** @var User $actor */
        $actor = $request->user();

        $cancelled = $this->reservationService->cancelReservation($reservation, $actor);

        return new ReservationResource($cancelled);
    }

    public function fulfill(Request $request, Reservation $reservation): BorrowingResource
    {
        Gate::authorize('fulfill', $reservation);

        $validated = $request->validate([
            'copy_id' => ['nullable', 'integer', 'exists:book_copies,id'],
        ]);

        /** @var User $staff */
        $staff = $request->user();

        $copy = isset($validated['copy_id']) ? BookCopy::findOrFail($validated['copy_id']) : null;

        $borrowing = $this->reservationService->fulfillReservation($reservation, $staff, $copy);

        return new BorrowingResource($borrowing);
    }
}
