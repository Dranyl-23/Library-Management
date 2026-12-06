<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMemberRequest;
use App\Http\Requests\Api\V1\UpdateMemberRequest;
use App\Http\Resources\Api\V1\BorrowingResource;
use App\Http\Resources\Api\V1\FineResource;
use App\Http\Resources\Api\V1\MemberResource;
use App\Http\Resources\Api\V1\ReservationResource;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class MemberController extends Controller
{
    public function __construct(public MemberService $memberService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Member::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = Member::query()
            ->with('user:id,email,status,email_verified_at')
            ->withCount('activeBorrowings');

        if ($status = $request->query('membership_status')) {
            $query->where('membership_status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $escapedSearch = addcslashes(mb_substr($search, 0, 120), '%_\\');
            $query->where(function ($q) use ($escapedSearch): void {
                $q->where('member_number', 'like', "%{$escapedSearch}%")
                    ->orWhere('student_id', 'like', "%{$escapedSearch}%")
                    ->orWhere('first_name', 'like', "%{$escapedSearch}%")
                    ->orWhere('last_name', 'like', "%{$escapedSearch}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', "%{$escapedSearch}%"));
            });
        }

        return MemberResource::collection($query->latest('id')->paginate($perPage));
    }

    public function store(StoreMemberRequest $request): JsonResponse
    {
        Gate::authorize('create', Member::class);

        $member = $this->memberService->registerMember($request->validated(), $request->user());

        return (new MemberResource($member))->response()->setStatusCode(201);
    }

    public function show(Member $member): MemberResource
    {
        Gate::authorize('view', $member);

        return new MemberResource($member->load('user:id,email,status,email_verified_at')->loadCount('activeBorrowings'));
    }

    public function summary(Member $member): JsonResponse
    {
        Gate::authorize('view', $member);

        $summary = $this->memberService->memberSummary($member);

        return response()->json([
            'data' => [
                'member' => new MemberResource($summary['member']),
                'active_borrowings' => BorrowingResource::collection($summary['active_borrowings']),
                'recent_borrowings' => BorrowingResource::collection($summary['recent_borrowings']),
                'reservations' => ReservationResource::collection($summary['reservations']),
                'fines' => FineResource::collection($summary['fines']),
                'unpaid_fines_total' => $summary['unpaid_fines_total'],
            ],
        ]);
    }

    public function approve(Request $request, Member $member): MemberResource
    {
        Gate::authorize('create', Member::class);

        /** @var User $staff */
        $staff = $request->user();

        $approved = $this->memberService->approveMember($member, $staff);

        return new MemberResource($approved);
    }

    public function reject(Request $request, Member $member): MemberResource
    {
        Gate::authorize('create', Member::class);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $staff */
        $staff = $request->user();

        $rejected = $this->memberService->rejectMember($member, $staff, $validated['reason'] ?? null);

        return new MemberResource($rejected);
    }

    public function update(UpdateMemberRequest $request, Member $member): MemberResource
    {
        Gate::authorize('update', $member);

        $validated = $request->validated();

        // Prevent self-service users without members.manage from escalating status or identifiers
        if (! $request->user()?->hasPermission('members.manage')) {
            $validated = Arr::only($validated, [
                'first_name',
                'last_name',
                'contact_number',
                'address',
                'email',
                'current_password',
            ]);
        }

        $updated = $this->memberService->updateMember($member, $validated, $request->user());

        return new MemberResource($updated);
    }
}
