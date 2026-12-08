<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PublicRegistrationRequest;
use App\Http\Resources\Api\V1\MemberResource;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use App\Services\AuditLogService;
use App\Services\MemberService;
use App\Services\PolicyService;
use App\Services\StaffAlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicRegistrationController extends Controller
{
    public function __construct(
        public MemberService $memberService,
        public AuditLogService $auditLogService,
        public PolicyService $policyService,
        public StaffAlertService $staffAlertService,
    ) {}

    public function register(PublicRegistrationRequest $request): JsonResponse
    {
        if (! $this->policyService->allowsPublicRegistration()) {
            return response()->json([
                'message' => 'Online self-registration is currently disabled. Please visit the library circulation desk to register.',
                'error_code' => 'PUBLIC_REGISTRATION_DISABLED',
            ], 403);
        }

        $member = $this->memberService->selfRegisterMember($request->validated());

        return response()->json([
            'message' => 'Registration submitted! Please verify your email address. A librarian will then review and approve your account.',
            'data' => new MemberResource($member),
        ], 201);
    }

    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        if (! $request->hasValidSignature(false)) {
            return response()->json([
                'message' => 'This email verification link is invalid or has expired.',
                'error_code' => 'INVALID_VERIFICATION_LINK',
            ], 403);
        }

        $user = User::query()->find($id);

        if (! $user || ! hash_equals(sha1((string) $user->email), $hash)) {
            return response()->json([
                'message' => 'This email verification link does not match any account.',
                'error_code' => 'INVALID_VERIFICATION_LINK',
            ], 403);
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();

            $this->auditLogService->record(
                actor: $user,
                action: 'auth.email_verified',
                subjectType: User::class,
                subjectId: $user->id,
            );

            if ($user->status === UserStatus::Pending) {
                $this->staffAlertService->notifyMemberReadyForApproval($user);
            }
        }

        $requiresApproval = $user->status === UserStatus::Pending;
        $message = $requiresApproval
            ? 'Your email address has been verified. Once a librarian approves your membership, you can sign in.'
            : 'Your email address has been verified! You can now sign in to your Folio account.';

        return response()->json([
            'message' => $message,
            'data' => [
                'email_verified' => true,
                'requires_approval' => $requiresApproval,
                'status' => $user->status->value,
            ],
        ]);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $user = User::query()->where('email', strtolower(trim($validated['email'])))->first();

        if (
            $user
            && $user->email_verified_at === null
            && in_array($user->status, [UserStatus::Active, UserStatus::Pending], true)
        ) {
            $context = $user->status === UserStatus::Pending
                ? VerifyEmailNotification::CONTEXT_REGISTRATION
                : VerifyEmailNotification::CONTEXT_ACCOUNT_CREATED;

            $user->notify(new VerifyEmailNotification($context));

            $this->auditLogService->record(
                actor: $user,
                action: 'auth.verification_resent',
                subjectType: User::class,
                subjectId: $user->id,
            );
        }

        // Anti-enumeration: identical 200 response whether account exists or is already verified
        return response()->json([
            'message' => 'If an unverified account exists for that email address, a fresh verification link has been sent.',
        ]);
    }
}
