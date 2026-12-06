<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Static bcrypt hash used for constant-time verification when an account does not exist.
     */
    private const DUMMY_PASSWORD_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __construct(public AuditLogService $auditLogService) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $email = strtolower(trim($validated['email']));

        $user = User::with(['role.permissions', 'member'])
            ->where('email', $email)
            ->first();

        $passwordMatches = Hash::check(
            $validated['password'],
            $user !== null ? $user->password : self::DUMMY_PASSWORD_HASH
        );

        if (! $user || ! $passwordMatches) {
            $this->auditLogService->record(
                actor: $user,
                action: 'auth.login_failed',
                subjectType: User::class,
                subjectId: $user?->id,
                after: ['email' => $validated['email']],
            );

            return response()->json([
                'message' => 'The provided credentials are incorrect.',
                'error_code' => 'INVALID_CREDENTIALS',
            ], 401);
        }

        if ($user->status === UserStatus::Pending) {
            $this->auditLogService->record(
                actor: $user,
                action: 'auth.login_blocked_pending',
                subjectType: User::class,
                subjectId: $user->id,
            );

            if ($user->email_verified_at === null) {
                return response()->json([
                    'message' => 'Please verify your email address first. After verification, a librarian will approve your account.',
                    'error_code' => 'EMAIL_UNVERIFIED',
                ], 403);
            }

            return response()->json([
                'message' => 'Your email is verified, and your library membership is pending librarian approval.',
                'error_code' => 'ACCOUNT_PENDING_APPROVAL',
            ], 403);
        }

        if ($user->status !== UserStatus::Active) {
            $this->auditLogService->record(
                actor: $user,
                action: 'auth.login_blocked_inactive',
                subjectType: User::class,
                subjectId: $user->id,
            );

            if ($user->isMember() && $user->member?->membership_status === MembershipStatus::Rejected) {
                return response()->json([
                    'message' => 'Your library membership application was declined. Please contact the circulation desk.',
                    'error_code' => 'MEMBERSHIP_REJECTED',
                ], 403);
            }

            return response()->json([
                'message' => 'Your account is inactive or suspended. Please contact the library administrator.',
                'error_code' => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        if ($user->email_verified_at === null) {
            $this->auditLogService->record(
                actor: $user,
                action: 'auth.login_blocked_unverified',
                subjectType: User::class,
                subjectId: $user->id,
            );

            return response()->json([
                'message' => 'Please verify your email address before signing in. Check your inbox or request a fresh verification link below.',
                'error_code' => 'EMAIL_UNVERIFIED',
            ], 403);
        }

        if ($user->isMember() && $user->member && $user->member->membership_status !== MembershipStatus::Active) {
            $errorCode = match ($user->member->membership_status) {
                MembershipStatus::Pending => 'ACCOUNT_PENDING_APPROVAL',
                MembershipStatus::Rejected => 'MEMBERSHIP_REJECTED',
                MembershipStatus::Expired => 'MEMBERSHIP_EXPIRED',
                default => 'MEMBERSHIP_INACTIVE',
            };

            $message = match ($errorCode) {
                'ACCOUNT_PENDING_APPROVAL' => 'Your library membership is pending librarian approval.',
                'MEMBERSHIP_EXPIRED' => 'Your library membership has expired. Please contact the circulation desk to renew.',
                default => 'Your library membership is inactive, rejected, or suspended.',
            };

            return response()->json([
                'message' => $message,
                'error_code' => $errorCode,
            ], 403);
        }

        $expirationMinutes = config('sanctum.expiration');
        $expiresAt = is_numeric($expirationMinutes) ? now()->addMinutes((int) $expirationMinutes) : null;

        $tokenResult = $user->createToken(
            name: $validated['device_name'] ?? 'vue-spa',
            abilities: ['*'],
            expiresAt: $expiresAt,
        );

        $this->auditLogService->record(
            actor: $user,
            action: 'auth.login',
            subjectType: User::class,
            subjectId: $user->id,
        );

        return response()->json([
            'message' => 'Authenticated successfully.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $tokenResult->plainTextToken,
                'expires_at' => $expiresAt?->toIso8601String(),
            ],
        ]);
    }

    public function me(Request $request): UserResource
    {
        $user = $request->user()->load(['role.permissions', 'member']);

        return new UserResource($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            $currentToken = $user->currentAccessToken();
            if ($currentToken instanceof PersonalAccessToken) {
                $currentToken->delete();
            } else {
                $user->tokens()->delete();
            }

            $this->auditLogService->record(
                actor: $user,
                action: 'auth.logout',
                subjectType: User::class,
                subjectId: $user->id,
            );
        }

        return response()->json(null, 204);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'The current password is incorrect.',
                'error_code' => 'INVALID_CURRENT_PASSWORD',
                'errors' => [
                    'current_password' => ['The current password is incorrect.'],
                ],
            ], 422);
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        // Revoke all other active sessions/tokens after a password change
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->whereKeyNot($currentToken->getKey())->delete();
        }

        $this->auditLogService->record(
            actor: $user,
            action: 'auth.password_updated',
            subjectType: User::class,
            subjectId: $user->id,
        );

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }
}
