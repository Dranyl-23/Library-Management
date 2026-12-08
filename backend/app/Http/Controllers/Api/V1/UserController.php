<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipStatus;
use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use App\Services\AuditLogService;
use App\Services\MemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function __construct(
        public AuditLogService $auditLogService,
        public MemberService $memberService,
    ) {}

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
            $escapedSearch = addcslashes(mb_substr($search, 0, 120), '%_\\');
            $query->where(function ($q) use ($escapedSearch): void {
                $q->where('name', 'like', "%{$escapedSearch}%")
                    ->orWhere('email', 'like', "%{$escapedSearch}%");
            });
        }

        return UserResource::collection($query->latest('id')->paginate($perPage));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $request): User {
            $normalizedEmail = Str::lower(trim((string) $validated['email']));

            $user = User::create([
                'role_id' => $validated['role_id'],
                'name' => $validated['name'],
                'email' => $normalizedEmail,
                'password' => $validated['password'],
                'status' => $validated['status'] ?? UserStatus::Active,
            ]);

            $user->load('role');

            if ($user->role?->slug === RoleSlug::Member->value) {
                $parts = preg_split('/\s+/', trim($user->name), 2) ?: [$user->name];
                $firstName = $parts[0] ?: $user->name;
                $lastName = $parts[1] ?? $firstName;

                Member::create([
                    'user_id' => $user->id,
                    'member_number' => $this->memberService->generateUniqueMemberNumber($user->id),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'contact_number' => 'N/A',
                    'address' => 'Not provided yet',
                    'membership_status' => match ($user->status) {
                        UserStatus::Active => MembershipStatus::Active,
                        UserStatus::Pending => MembershipStatus::Pending,
                        UserStatus::Suspended => MembershipStatus::Suspended,
                        default => MembershipStatus::Inactive,
                    },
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

            DB::afterCommit(static function () use ($user): void {
                $user->notify(new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_ACCOUNT_CREATED));
            });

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
            $lockedUser = User::with(['role', 'member'])->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $before = $lockedUser->toArray();

            $passwordChanged = ! empty($validated['password']);
            if (! $passwordChanged) {
                unset($validated['password']);
            }

            $actor = $request->user();
            $adminRoleId = Role::where('slug', RoleSlug::Admin->value)->value('id');
            $targetRoleId = isset($validated['role_id']) ? (int) $validated['role_id'] : (int) $lockedUser->role_id;
            $targetStatusVal = isset($validated['status'])
                ? ($validated['status'] instanceof UserStatus ? $validated['status']->value : (string) $validated['status'])
                : $lockedUser->status->value;

            $isCurrentlyAdmin = $lockedUser->isAdmin();
            $willRemainActiveAdmin = $targetRoleId === (int) $adminRoleId && $targetStatusVal === UserStatus::Active->value;

            if ($actor && $actor->id === $lockedUser->id && $isCurrentlyAdmin && ! $willRemainActiveAdmin) {
                throw new DomainException(
                    message: 'You cannot deactivate, suspend, or remove administrator privileges from your own account.',
                    errorCode: 'SELF_GOVERNANCE_LOCKOUT',
                    statusCode: 409,
                );
            }

            if ($isCurrentlyAdmin && ! $willRemainActiveAdmin) {
                $otherActiveAdmins = User::query()
                    ->where('role_id', $adminRoleId)
                    ->where('status', UserStatus::Active)
                    ->whereNotNull('email_verified_at')
                    ->whereKeyNot($lockedUser->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherActiveAdmins === 0) {
                    throw new DomainException(
                        message: 'Cannot deactivate or demote the last active administrator account.',
                        errorCode: 'LAST_ADMIN_PROTECTED',
                        statusCode: 409,
                    );
                }
            }

            $emailChanged = false;
            if (isset($validated['email'])) {
                $validated['email'] = Str::lower(trim((string) $validated['email']));
                $emailChanged = $validated['email'] !== Str::lower(trim((string) $lockedUser->email));
            }

            $roleChanged = isset($validated['role_id']) && (int) $validated['role_id'] !== (int) $lockedUser->role_id;
            $statusChanged = isset($validated['status']) && $targetStatusVal !== $lockedUser->status->value;

            $lockedUser->update($validated);
            if ($emailChanged) {
                $lockedUser->forceFill(['email_verified_at' => null])->save();
            }
            $lockedUser->load(['role', 'member']);

            // Revoke tokens whenever account is inactive/suspended, password changes, role changes, or email changes
            if ($lockedUser->status !== UserStatus::Active || $passwordChanged || $roleChanged || $emailChanged) {
                $lockedUser->tokens()->delete();
            }

            if ($emailChanged) {
                DB::afterCommit(static function () use ($lockedUser): void {
                    $lockedUser->notify(new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_EMAIL_CHANGE));
                });
            }

            // Provision missing Member profile if switched to member role, and sync status changes
            if ($lockedUser->role?->slug === RoleSlug::Member->value && ! $lockedUser->member) {
                $parts = preg_split('/\s+/', trim($lockedUser->name), 2) ?: [$lockedUser->name];
                $firstName = $parts[0] ?: $lockedUser->name;
                $lastName = $parts[1] ?? $firstName;

                Member::create([
                    'user_id' => $lockedUser->id,
                    'member_number' => $this->memberService->generateUniqueMemberNumber($lockedUser->id),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'contact_number' => 'N/A',
                    'address' => 'Not provided yet',
                    'membership_status' => match ($lockedUser->status) {
                        UserStatus::Active => MembershipStatus::Active,
                        UserStatus::Pending => MembershipStatus::Pending,
                        UserStatus::Suspended => MembershipStatus::Suspended,
                        default => MembershipStatus::Inactive,
                    },
                    'registered_at' => now(),
                ]);
            } elseif ($statusChanged && $lockedUser->member) {
                $lockedUser->member->update([
                    'membership_status' => match ($lockedUser->status) {
                        UserStatus::Active => MembershipStatus::Active,
                        UserStatus::Pending => MembershipStatus::Pending,
                        UserStatus::Suspended => MembershipStatus::Suspended,
                        default => MembershipStatus::Inactive,
                    },
                ]);
            }

            $this->auditLogService->record(
                actor: $actor,
                action: 'user.updated',
                subjectType: User::class,
                subjectId: $lockedUser->id,
                before: $before,
                after: $lockedUser->fresh()?->toArray(),
            );

            return $lockedUser;
        });

        return new UserResource($updatedUser->load(['role.permissions', 'member']));
    }

    public function resendVerification(Request $request, User $user): JsonResponse
    {
        if ($user->email_verified_at !== null) {
            throw new DomainException(
                message: 'This account already has a verified email address.',
                errorCode: 'EMAIL_ALREADY_VERIFIED',
                statusCode: 409,
            );
        }

        $context = $user->status === UserStatus::Pending
            ? VerifyEmailNotification::CONTEXT_REGISTRATION
            : VerifyEmailNotification::CONTEXT_ACCOUNT_CREATED;

        $user->notify(new VerifyEmailNotification($context));

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'auth.verification_resent_by_admin',
            subjectType: User::class,
            subjectId: $user->id,
        );

        return response()->json([
            'message' => "Verification email sent to {$user->email}.",
        ]);
    }

    public function roles(): JsonResponse
    {
        return response()->json([
            'data' => Role::with('permissions')->orderBy('id')->get(),
        ]);
    }
}
