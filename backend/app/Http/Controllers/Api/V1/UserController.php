<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipStatus;
use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = User::query()->with(['role.permissions', 'member']);

        if ($roleSlug = $request->query('role')) {
            $query->whereHas('role', fn ($rq) => $rq->where('slug', $roleSlug));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return UserResource::collection($query->latest('id')->paginate($perPage));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $request): User {
            $user = User::create([
                'role_id' => $validated['role_id'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'status' => $validated['status'] ?? UserStatus::Active,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->load('role');

            if ($user->role?->slug === RoleSlug::Member->value) {
                $parts = preg_split('/\s+/', trim($user->name), 2) ?: [$user->name];
                $firstName = $parts[0] ?: $user->name;
                $lastName = $parts[1] ?? $firstName;

                Member::create([
                    'user_id' => $user->id,
                    'member_number' => sprintf('MBR-%s-%04d', now()->format('Y'), $user->id),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'contact_number' => 'N/A',
                    'address' => 'Not provided yet',
                    'membership_status' => $user->status === UserStatus::Active
                        ? MembershipStatus::Active
                        : ($user->status === UserStatus::Suspended ? MembershipStatus::Suspended : MembershipStatus::Inactive),
                    'registered_at' => now(),
                ]);
            }

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'user.created',
                subjectType: User::class,
                subjectId: $user->id,
                after: $user->toArray(),
            );

            return $user;
        });

        return (new UserResource($user->load(['role.permissions', 'member'])))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load(['role.permissions', 'member']));
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $validated = $request->validated();

        $updatedUser = DB::transaction(function () use ($validated, $user, $request): User {
            $before = $user->toArray();

            if (empty($validated['password'])) {
                unset($validated['password']);
            }

            $user->update($validated);

            if ($user->status !== UserStatus::Active) {
                $user->tokens()->delete();
            }

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'user.updated',
                subjectType: User::class,
                subjectId: $user->id,
                before: $before,
                after: $user->fresh()?->toArray(),
            );

            return $user;
        });

        return new UserResource($updatedUser->load(['role.permissions', 'member']));
    }

    public function roles(): JsonResponse
    {
        return response()->json([
            'data' => Role::with('permissions')->orderBy('id')->get(),
        ]);
    }
}
